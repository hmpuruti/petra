<?php

namespace Tests\Feature;

use App\Enum\BankImportStatus;
use App\Enum\BankLineStatus;
use App\Enum\DonationFormStatus;
use App\Enum\DonationStatus;
use App\Enum\MatchState;
use App\Enum\MatchType;
use App\Enum\PledgeStatus;
use App\Enum\Role;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Models\Donation;
use App\Models\DonationForm;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use App\Services\Bank\CrdbStatementParser;
use App\Services\Bank\ReconciliationMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BankReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function user(Role $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_super_admin' => false,
            'email_verified_at' => now(),
        ]);
    }

    // ── Synthetic CRDB-layout PDF fixture ───────────────────────────────────

    /**
     * Build a minimal PDF whose text stream mimics the real CRDB layout
     * (positions taken from the analysed sample statement).
     *
     * @param  array<int, array{0: float, 1: float, 2: string}>  $items  [x, y, text]
     */
    protected function buildPdf(array $items): string
    {
        $ops = "BT\n";
        foreach ($items as [$x, $y, $text]) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
            $ops .= sprintf("1 0 0 1 %.1F %.1F Tm (%s) Tj\n", $x, $y, $escaped);
        }
        $ops .= "ET\n";

        $stream = gzcompress($ops);
        $pdf = "%PDF-1.5\n<< /Filter /FlateDecode >>\nstream\n{$stream}\nendstream\n%%EOF";

        $path = tempnam(sys_get_temp_dir(), 'crdb').'.pdf';
        file_put_contents($path, $pdf);

        return $path;
    }

    /**
     * A statement with three transactions: a credit quoting a PETRA reference
     * (ref wrapped across two fragments), a debit charge, then another credit.
     */
    protected function fixturePdf(bool $tamperClosing = false): string
    {
        $y = 800;
        $line = function (array $frags) use (&$y) {
            $items = array_map(fn ($f) => [$f[0], $y, $f[1]], $frags);
            $y -= 12;

            return $items;
        };

        $closing = $tamperClosing ? '9,999,999.99' : '2,590,000.00';

        $rows = [
            // Header block
            $line([[388, 'Statement Date   : '], [465, '22-06-2026']]),
            $line([[388, 'Statement Period: '], [465, '01-06-2026'], [510, 'to'], [520, '30-06-2026']]),
            $line([[215, 'Old Account No'], [330, '01J1234567800'], [399, 'Opening Balance'], [516, '1,000,000.00']]),
            $line([[215, 'Account No'], [340, '10009876543']]),
            $line([[215, 'Total Debit'], [333, '10,000.00'], [399, 'Closing Balance'], [520, $closing]]),
            $line([[215, 'Total Credit'], [333, '1,600,000.00'], [399, 'Currency'], [554, 'TZS']]),
            // Table header
            $line([[88, 'VALUE DATE'], [161, 'REFERENCE'], [241, 'DETAILS'], [337, ' DEBIT'], [424, ' CREDIT'], [499, ' BOOK BALANCE']]),
            $line([[37, 'DATE']]),
            // Row 1: credit with wrapped ref + PETRA reference in narration
            $line([[225, 'Funds Transfer From']]),
            $line([[225, 'AMINA HASSAN']]),
            $line([[145, 'FT26155ABC1\\K'], [225, 'AGENCY FT FROM AMINA']]),
            $line([[26, '02-06-2026'], [89, '02-06-2026'], [441, '1,100,000.00'], [526, '2,100,000.00']]),
            $line([[145, 'JT'], [225, 'HASSAN TO PETRA']]),
            $line([[225, 'PETRA-2026-000101 donation N/A']]),
            // Row 2: debit charge
            $line([[225, 'VAT ON CHARGES']]),
            $line([[145, 'FT26156CHG99\\X'], [225, 'AC-TZS10009876543']]),
            $line([[26, '03-06-2026'], [89, '03-06-2026'], [364, '10,000.00'], [526, '2,090,000.00']]),
            // Row 3: plain credit
            $line([[225, 'Cash DepositCASH']]),
            $line([[145, 'TT26160XYZ7\\JN'], [225, 'DEPOSIT BY WELL WISHER']]),
            $line([[26, '08-06-2026'], [89, '08-06-2026'], [448, '500,000.00'], [526, '2,590,000.00']]),
            // Footer
            $line([[20, 'Kindly examine this statement immediately.']]),
        ];

        return $this->buildPdf(array_merge(...$rows));
    }

    // ── Parser ──────────────────────────────────────────────────────────────

    public function test_parser_reads_header_rows_and_wrapped_refs(): void
    {
        $statement = (new CrdbStatementParser)->parse($this->fixturePdf());

        $this->assertSame('10009876543', $statement->accountNo);
        $this->assertSame('2026-06-01', $statement->periodStart);
        $this->assertSame(1_000_000.00, $statement->openingBalance);
        $this->assertSame(2_590_000.00, $statement->closingBalance);
        $this->assertCount(3, $statement->lines);
        $this->assertSame([], $statement->validationIssues);

        [$first, $second, $third] = $statement->lines;
        $this->assertSame('FT26155ABC1\\KJT', $first->bankRef); // wrap joined
        $this->assertTrue($first->isCredit);
        $this->assertSame(1_100_000.00, $first->amount);
        $this->assertStringContainsString('PETRA-2026-000101', $first->narration);

        $this->assertFalse($second->isCredit);
        $this->assertSame(10_000.00, $second->amount);

        $this->assertTrue($third->isCredit);
        $this->assertSame('TT26160XYZ7\\JN', $third->bankRef);
    }

    public function test_tampered_balance_flags_import_for_review(): void
    {
        $statement = (new CrdbStatementParser)->parse($this->fixturePdf(tamperClosing: true));

        $this->assertNotEmpty($statement->validationIssues);
    }

    // ── Upload endpoint + dedupe ────────────────────────────────────────────

    public function test_upload_parses_extracts_and_dedupes_across_imports(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $path = $this->fixturePdf();
        $upload = fn () => new UploadedFile($path, 'statement.pdf', 'application/pdf', null, true);

        $this->actingAs($finance)
            ->post(route('bank-imports.store'), ['statement' => $upload(), 'bank' => 'CRDB'])
            ->assertRedirect();

        $import = BankStatementImport::first();
        $this->assertSame(BankImportStatus::Processed, $import->status);
        $this->assertSame(3, $import->lines_count);
        $this->assertSame(0, $import->duplicates_count);
        $this->assertSame('PETRA-2026-000101', $import->lines()->first()->extracted_reference);

        // Re-uploading the same statement marks every line a duplicate.
        $this->actingAs($finance)
            ->post(route('bank-imports.store'), ['statement' => $upload(), 'bank' => 'CRDB'])
            ->assertRedirect();

        $second = BankStatementImport::latest('id')->first();
        $this->assertSame(3, $second->duplicates_count);
        $this->assertSame(3, $second->lines()->where('status', BankLineStatus::Duplicate->value)->count());
    }

    public function test_upload_requires_import_capability(): void
    {
        $this->actingAs($this->user(Role::BoardAuditor))
            ->get(route('bank-imports.create'))
            ->assertForbidden();

        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->get(route('bank-imports.create'))
            ->assertForbidden();
    }

    // ── Matching rules ──────────────────────────────────────────────────────

    protected function makeImportWithLine(array $attrs = []): BankStatementLine
    {
        $import = BankStatementImport::create([
            'bank' => 'CRDB',
            'original_filename' => 'test.pdf',
            'path' => 'bank-imports/test.pdf',
            'status' => BankImportStatus::Processed->value,
            'currency' => 'TZS',
        ]);

        return BankStatementLine::create([
            'bank_statement_import_id' => $import->id,
            'row_no' => 1,
            'txn_date' => now()->toDateString(),
            'direction' => \App\Enum\LineDirection::Credit->value,
            'amount' => 100_000,
            'dedupe_hash' => sha1(uniqid()),
            'status' => BankLineStatus::Unmatched->value,
            ...$attrs,
        ]);
    }

    public function test_matcher_prefers_petra_reference_and_boosts_exact_amount(): void
    {
        $form = DonationForm::create([
            'reference' => 'PETRA-2026-000777',
            'donor_name' => 'Neema Test',
            'amount' => 250_000,
            'currency' => 'TZS',
            'purpose' => 1,
            'status' => DonationFormStatus::AwaitingPayment->value,
        ]);

        $line = $this->makeImportWithLine([
            'amount' => 250_000,
            'narration' => 'AGENCY FT FROM NEEMA quoting PETRA-2026-000777 donation',
            'extracted_reference' => 'PETRA-2026-000777',
        ]);

        app(ReconciliationMatcher::class)->suggestForLine($line);

        $match = $line->matches()->first();
        $this->assertNotNull($match);
        $this->assertSame(MatchType::PetraReference, $match->match_type);
        $this->assertSame($form->id, $match->donation_form_id);
        $this->assertSame(98, $match->confidence);
        $this->assertSame(BankLineStatus::Suggested, $line->fresh()->status);
    }

    public function test_matcher_matches_phone_to_donor_pledge(): void
    {
        $donor = Donor::factory()->create(['primary_phone' => '255712999888']);
        $pledge = Pledge::factory()->create([
            'donor_id' => $donor->id,
            'status' => PledgeStatus::Confirmed->value,
            'amount' => 300_000,
            'balance' => 300_000,
        ]);

        $line = $this->makeImportWithLine([
            'amount' => 300_000,
            'narration' => 'C2BMPESA DEPOSIT FROM 255712999888 TO ACC',
            'extracted_phone' => '712999888',
        ]);

        app(ReconciliationMatcher::class)->suggestForLine($line);

        $match = $line->matches()->first();
        $this->assertSame(MatchType::PhoneInNarration, $match->match_type);
        $this->assertSame($pledge->id, $match->pledge_id);
        $this->assertSame(85, $match->confidence); // 75 + exact-balance boost
    }

    public function test_amount_date_rule_matches_unique_pledge_on_phoneless_tips_line(): void
    {
        $donor = Donor::factory()->create(['name' => 'Habari Trust']);
        $pledge = Pledge::factory()->create([
            'donor_id' => $donor->id,
            'status' => PledgeStatus::Confirmed->value,
            'amount' => 275_000,
            'balance' => 275_000,
            'expected_date' => now(),
        ]);

        // Phone-less TIPS line: no reference, no phone, no counterparty name,
        // only an institution label. Amount + date match the pledge uniquely.
        $line = $this->makeImportWithLine([
            'amount' => 275_000,
            'txn_date' => now()->toDateString(),
            'narration' => 'FSP Disburse Fund from 922746 - TIPS- CRDB',
            'source_channel' => 'tips',
            'counterparty_institution' => 'CRDB',
        ]);

        app(ReconciliationMatcher::class)->suggestForLine($line);

        $match = $line->matches()->first();
        $this->assertNotNull($match);
        $this->assertSame(MatchType::AmountDate, $match->match_type);
        $this->assertSame($pledge->id, $match->pledge_id);
        $this->assertSame(50, $match->confidence);

        // Reasons must warn that the sender is unconfirmed.
        $joined = strtolower(implode(' ', $match->reasons));
        $this->assertStringContainsString('verify', $joined);
    }

    public function test_amount_date_rule_declines_when_two_candidates_share_the_amount(): void
    {
        foreach (['Donor One', 'Donor Two'] as $name) {
            $donor = Donor::factory()->create(['name' => $name]);
            Pledge::factory()->create([
                'donor_id' => $donor->id,
                'status' => PledgeStatus::Confirmed->value,
                'amount' => 275_000,
                'balance' => 275_000,
                'expected_date' => now(),
            ]);
        }

        $line = $this->makeImportWithLine([
            'amount' => 275_000,
            'txn_date' => now()->toDateString(),
            'narration' => 'FSP Disburse Fund from 922746 - TIPS- NMB',
            'source_channel' => 'tips',
            'counterparty_institution' => 'NMB',
        ]);

        app(ReconciliationMatcher::class)->suggestForLine($line);

        // Ambiguous amount → no suggestion at all.
        $this->assertNull($line->matches()->first());
    }

    public function test_reference_rule_still_wins_when_narration_quotes_a_petra_reference(): void
    {
        // Even alongside an amount+date candidate, the PETRA reference must take
        // precedence (rule order preserved).
        $donor = Donor::factory()->create();
        Pledge::factory()->create([
            'donor_id' => $donor->id,
            'status' => PledgeStatus::Confirmed->value,
            'amount' => 320_000,
            'balance' => 320_000,
            'expected_date' => now(),
        ]);

        $form = DonationForm::create([
            'reference' => 'PETRA-2026-000909',
            'donor_name' => 'Quoted Donor',
            'amount' => 320_000,
            'currency' => 'TZS',
            'purpose' => 1,
            'status' => DonationFormStatus::AwaitingPayment->value,
        ]);

        $line = $this->makeImportWithLine([
            'amount' => 320_000,
            'txn_date' => now()->toDateString(),
            'narration' => 'Payment quoting PETRA-2026-000909',
            'extracted_reference' => 'PETRA-2026-000909',
        ]);

        app(ReconciliationMatcher::class)->suggestForLine($line);

        $match = $line->matches()->first();
        $this->assertSame(MatchType::PetraReference, $match->match_type);
        $this->assertSame($form->id, $match->donation_form_id);
    }

    public function test_mpesa_person_credit_with_known_phone_still_gets_phone_match(): void
    {
        $donor = Donor::factory()->create(['primary_phone' => '255766111222']);
        $pledge = Pledge::factory()->create([
            'donor_id' => $donor->id,
            'status' => PledgeStatus::Confirmed->value,
            'amount' => 90_000,
            'balance' => 90_000,
        ]);

        $line = $this->makeImportWithLine([
            'amount' => 90_000,
            'narration' => 'Customer Send Money from 255766111222 - JANE DOE',
            'source_channel' => 'mpesa',
            'extracted_phone' => '766111222',
            'counterparty_name' => 'JANE DOE',
        ]);

        app(ReconciliationMatcher::class)->suggestForLine($line);

        $match = $line->matches()->first();
        $this->assertSame(MatchType::PhoneInNarration, $match->match_type);
        $this->assertSame($pledge->id, $match->pledge_id);
        $this->assertSame(85, $match->confidence);
    }

    // ── Maker-checker application ───────────────────────────────────────────

    public function test_full_flow_propose_then_second_officer_approves_creates_donation(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $director = $this->user(Role::ExecutiveDirector);

        $donor = Donor::factory()->create();
        $form = DonationForm::create([
            'reference' => 'PETRA-2026-000555',
            'donor_id' => $donor->id,
            'donor_name' => $donor->name,
            'amount' => 400_000,
            'currency' => 'TZS',
            'purpose' => 1,
            'status' => DonationFormStatus::AwaitingPayment->value,
        ]);

        $line = $this->makeImportWithLine([
            'amount' => 400_000,
            'bank_ref' => 'FT26160TEST1\\AB',
            'narration' => 'FT quoting PETRA-2026-000555',
            'extracted_reference' => 'PETRA-2026-000555',
        ]);
        app(ReconciliationMatcher::class)->suggestForLine($line);
        $match = $line->matches()->first();

        // Maker: finance confirms the suggestion.
        $this->actingAs($finance)
            ->post(route('reconciliation.propose', $line), ['match_id' => $match->id])
            ->assertRedirect();
        $this->assertSame(MatchState::Proposed, $match->fresh()->state);

        // Finance cannot approve at all (capability), even someone else's.
        $this->actingAs($finance)
            ->post(route('reconciliation.approve', $match))
            ->assertForbidden();

        // Checker: director approves -> donation created + reconciled.
        $this->actingAs($director)
            ->post(route('reconciliation.approve', $match))
            ->assertRedirect();

        $match->refresh();
        $line->refresh();
        $this->assertSame(MatchState::Approved, $match->state);
        $this->assertSame(BankLineStatus::Matched, $line->status);

        $donation = Donation::find($line->matched_donation_id);
        $this->assertNotNull($donation);
        $this->assertSame(DonationStatus::Reconciled, $donation->status);
        $this->assertSame('FT26160TEST1\\AB', $donation->external_txn_id);
        $this->assertSame('PETRA-2026-000555', $donation->reference);
        $this->assertSame($donor->id, $donation->donor_id);
        $this->assertSame(DonationFormStatus::Matched, $form->fresh()->status);
    }

    public function test_proposer_cannot_approve_own_match(): void
    {
        // A (non-super) SystemAdmin-role user holds both capabilities.
        $admin = $this->user(Role::SystemAdmin);
        $pledge = Pledge::factory()->create(['amount' => 200_000, 'balance' => 200_000]);
        $line = $this->makeImportWithLine(['amount' => 200_000]);

        $this->actingAs($admin)
            ->post(route('reconciliation.propose', $line), ['pledge_id' => $pledge->id])
            ->assertRedirect();

        $match = $line->matches()->first();
        $this->assertSame(MatchState::Proposed, $match->state);

        // Same officer tries to approve -> blocked, still proposed.
        $this->actingAs($admin)->post(route('reconciliation.approve', $match));
        $this->assertSame(MatchState::Proposed, $match->fresh()->state);

        // A different officer approves; pledge gets the payment.
        $other = $this->user(Role::ExecutiveDirector);
        $this->actingAs($other)->post(route('reconciliation.approve', $match));

        $this->assertSame(MatchState::Approved, $match->fresh()->state);
        $pledge->refresh();
        $this->assertEquals(200_000, (float) $pledge->amount_paid);
        $this->assertSame(PledgeStatus::FullyPaid, $pledge->status);
    }

    public function test_ignore_and_anonymous_actions(): void
    {
        $finance = $this->user(Role::FinanceOfficer);

        $line = $this->makeImportWithLine();
        $this->actingAs($finance)
            ->post(route('reconciliation.ignore', $line))
            ->assertRedirect();
        $this->assertSame(BankLineStatus::Ignored, $line->fresh()->status);

        $line2 = $this->makeImportWithLine();
        $this->actingAs($finance)
            ->post(route('reconciliation.anonymous', $line2))
            ->assertRedirect();
        $this->assertSame(BankLineStatus::Anonymous, $line2->fresh()->status);

        // Auditors cannot touch the queue.
        $line3 = $this->makeImportWithLine();
        $this->actingAs($this->user(Role::BoardAuditor))
            ->post(route('reconciliation.ignore', $line3))
            ->assertForbidden();
    }

    // ── Index filters (search / amount band / sort) ─────────────────────────

    public function test_index_filters_by_search_amount_band_and_sort(): void
    {
        $finance = $this->user(Role::FinanceOfficer);

        $small = $this->makeImportWithLine([
            'amount' => 50_000,
            'txn_date' => '2026-01-01',
            'narration' => 'DEPOSIT FROM AMINA HASSAN',
            'bank_ref' => 'FT26001AAA\\K',
        ]);
        $mid = $this->makeImportWithLine([
            'amount' => 500_000,
            'txn_date' => '2026-02-01',
            'narration' => 'FUNDS TRANSFER FROM KIRK MOEN',
            'bank_ref' => 'FT26002BBB\\K',
        ]);
        $big = $this->makeImportWithLine([
            'amount' => 2_000_000,
            'txn_date' => '2026-03-01',
            'narration' => 'AGENCY FT FROM AMINA COMPANY',
            'bank_ref' => 'FT26003CCC\\K',
        ]);

        // Unfiltered: all three open lines come back.
        $this->actingAs($finance)
            ->get(route('reconciliation.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reconciliation/Index')
                ->has('lines.data', 3));

        // Search matches narration/bank ref — "AMINA" hits the small + big lines.
        // The unmatched stat badge counts the same filtered universe: both lines
        // are Unmatched, so the count matches the visible list length.
        $this->actingAs($finance)
            ->get(route('reconciliation.index', ['search' => 'AMINA']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('lines.data', 2)
                ->where('stats.unmatched', 2)
                ->where('filters.search', 'AMINA'));

        // Amount band filters to a single line.
        $this->actingAs($finance)
            ->get(route('reconciliation.index', ['amount_band' => 'over_1m']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('lines.data', 1)
                ->where('lines.data.0.id', $big->id)
                ->where('filters.amount_band', 'over_1m'));

        // Sort by amount → biggest first.
        $this->actingAs($finance)
            ->get(route('reconciliation.index', ['sort' => 'amount']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('lines.data.0.id', $big->id)
                ->where('lines.data.2.id', $small->id)
                ->where('filters.sort', 'amount'));

        // Sort by newest → most recent txn_date first.
        $this->actingAs($finance)
            ->get(route('reconciliation.index', ['sort' => 'newest']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('lines.data.0.id', $big->id)
                ->where('filters.sort', 'newest'));

        // Unknown params are ignored (whitelist), not echoed back.
        $this->actingAs($finance)
            ->get(route('reconciliation.index', ['sort' => 'bogus', 'amount_band' => 'nope']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('lines.data', 3)
                ->where('filters.sort', null)
                ->where('filters.amount_band', null));
    }
}
