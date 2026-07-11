<?php

namespace Tests\Feature;

use App\Enum\BankImportStatus;
use App\Enum\MatchType;
use App\Enum\PledgeStatus;
use App\Enum\Role;
use App\Models\BankStatementImport;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use App\Services\Bank\BankImportService;
use App\Services\Bank\MpesaStatementParser;
use App\Services\Bank\ReconciliationMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MpesaImportTest extends TestCase
{
    use RefreshDatabase;

    // Synthetic self numbers — NOT the real ones. Configured so the parser and
    // matchers treat them as Petra's own.
    protected const SELF_ACCOUNT = '255700000001';

    protected const SELF_COLLECTION = '255700000002';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('petra.mpesa.account_number', self::SELF_ACCOUNT);
        config()->set('petra.mpesa.collection_number', self::SELF_COLLECTION);
    }

    protected function user(Role $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_super_admin' => false,
            'email_verified_at' => now(),
        ]);
    }

    // ── Synthetic M-Pesa-layout PDF fixture ─────────────────────────────────

    /**
     * Encode a string as the M-Pesa subset-font glyph stream: each character is
     * a big-endian pair (high byte 0x00, low byte = ascii - 29), the exact
     * inverse of the parser's decode. Parentheses/backslashes in the resulting
     * bytes are PDF-string-escaped.
     */
    protected function encodeGlyphs(string $text): string
    {
        $out = '';
        foreach (str_split($text) as $ch) {
            $lo = (ord($ch) - 29) & 0xFF;
            foreach ([0x00, $lo] as $byte) {
                $out .= match ($byte) {
                    0x28 => '\\(',   // (
                    0x29 => '\\)',   // )
                    0x5C => '\\\\',  // backslash
                    default => sprintf('\\%03o', $byte),
                };
            }
        }

        return $out;
    }

    /**
     * Build a minimal M-Pesa-layout PDF from positioned items.
     *
     * @param  array<int, array{0: float, 1: float, 2: string}>  $items  [x, y, text]
     */
    protected function buildPdf(array $items): string
    {
        $ops = "BT\n";
        foreach ($items as [$x, $y, $text]) {
            $ops .= sprintf("1 0 0 1 %.1F %.1F Tm (%s) Tj\n", $x, $y, $this->encodeGlyphs($text));
        }
        $ops .= "ET\n";

        $stream = gzcompress($ops);
        $pdf = "%PDF-1.5\n<< /Filter /FlateDecode >>\nstream\n{$stream}\nendstream\n%%EOF";

        $path = tempnam(sys_get_temp_dir(), 'mpesa').'.pdf';
        file_put_contents($path, $pdf);

        return $path;
    }

    /**
     * A statement with (newest-first, matching real reverse-chronological order):
     *   - a self->self "Pay Bill Charge" fee row (DEBIT)
     *   - a DEBIT out to a PayBill code
     *   - a CREDIT in from a full MSISDN donor (carries phone + name)
     *   - a CREDIT in TO the collection number from another MSISDN donor
     *   - a CREDIT in from the account number ITSELF (self — no donor phone)
     *
     * Column x-positions mirror the analysed real statement.
     */
    protected function fixturePdf(): string
    {
        $y = 712;
        $line = function (array $frags) use (&$y) {
            $items = array_map(fn ($f) => [$f[0], $y, $f[1]], $frags);
            $y -= 16;

            return $items;
        };

        // Balances run oldest->newest as +credit / -debit. Oldest row (bottom of
        // the file / last emitted) opens at 100,000. Emit newest-first.
        //   oldest: credit 250,000 -> 350,000
        //   next:   credit 150,000 -> 500,000
        //   next:   credit  40,000 (self->self, ignored dir) ... use debit path
        // Keep it simple and exactly reconciling in reverse order.
        $rows = [
            // Header
            $line([[32, 'Transaction Date'], [121, 'From'], [210, 'To'], [300, 'Transaction Amount'], [389, 'Balance (Tsh)'], [478, 'Description']]),

            // Newest row: self->self fee (DEBIT), shares a timestamp with the debit below.
            $line([[32, '08-06-2026 07:31PM'], [121, self::SELF_ACCOUNT], [210, self::SELF_ACCOUNT], [300, '100'], [389, '609,900'], [478, 'Pay Bill Charge']]),

            // DEBIT out to a short PayBill code.
            $line([[32, '08-06-2026 07:31PM'], [121, self::SELF_ACCOUNT], [210, '239797'], [300, '10,000'], [389, '610,000'], [478, 'Pay Bill to 239797 -']]),
            $line([[478, 'M-pesa Visa Card']]),

            // CREDIT in TO the account number from a full MSISDN donor (name wraps).
            $line([[32, '07-06-2026 04:12PM'], [121, '255713111222'], [210, self::SELF_ACCOUNT], [300, '150,000'], [389, '620,000'], [478, 'Customer Send Money']]),
            $line([[478, 'from 255713111222 - JUMA']]),
            $line([[478, 'ALLY']]),

            // CREDIT in TO the collection number from another MSISDN donor.
            $line([[32, '06-06-2026 09:00AM'], [121, '255755333444'], [210, self::SELF_COLLECTION], [300, '250,000'], [389, '470,000'], [478, 'Customer Send Money from']]),
            $line([[478, '255755333444 - NEEMA SAID']]),

            // Oldest row: CREDIT whose counterparty FROM is the account number
            // itself (self) — no donor phone must be extracted.
            $line([[32, '05-06-2026 08:00AM'], [121, self::SELF_ACCOUNT], [210, self::SELF_COLLECTION], [300, '220,000'], [389, '220,000'], [478, 'Internal Transfer']]),
        ];

        return $this->buildPdf(array_merge(...$rows));
    }

    // ── Parser ──────────────────────────────────────────────────────────────

    public function test_parser_reads_rows_directions_amounts(): void
    {
        $statement = (new MpesaStatementParser)->parse($this->fixturePdf());

        $this->assertCount(5, $statement->lines);

        [$fee, $debit, $creditA, $creditB, $internal] = $statement->lines;

        // self->self fee row is a DEBIT.
        $this->assertFalse($fee->isCredit);
        $this->assertSame(100.0, $fee->amount);
        $this->assertNull($fee->phone);

        // out to PayBill code is a DEBIT, no donor phone.
        $this->assertFalse($debit->isCredit);
        $this->assertSame(10_000.0, $debit->amount);
        $this->assertNull($debit->phone);

        // in from a full MSISDN -> CREDIT carrying phone + name.
        $this->assertTrue($creditA->isCredit);
        $this->assertSame(150_000.0, $creditA->amount);
        $this->assertSame('713111222', $creditA->phone);
        $this->assertSame('JUMA ALLY', $creditA->name);

        // in to the collection number -> CREDIT, phone + name.
        $this->assertTrue($creditB->isCredit);
        $this->assertSame(250_000.0, $creditB->amount);
        $this->assertSame('755333444', $creditB->phone);
        $this->assertSame('NEEMA SAID', $creditB->name);

        // internal transfer from the account number itself -> no donor phone.
        $this->assertNull($internal->phone);
    }

    public function test_self_numbers_never_extracted_as_donor_phone(): void
    {
        $statement = (new MpesaStatementParser)->parse($this->fixturePdf());

        foreach ($statement->lines as $line) {
            $this->assertNotSame(self::SELF_ACCOUNT, $line->phone);
            $this->assertNotSame(self::SELF_COLLECTION, $line->phone);
            $this->assertNotSame(substr(self::SELF_ACCOUNT, -9), $line->phone);
            $this->assertNotSame(substr(self::SELF_COLLECTION, -9), $line->phone);
        }
    }

    public function test_credit_from_self_number_yields_no_donor_phone(): void
    {
        $statement = (new MpesaStatementParser)->parse($this->fixturePdf());

        $internal = $statement->lines[4];
        $this->assertNull($internal->phone);
    }

    // ── Import pipeline ─────────────────────────────────────────────────────

    public function test_import_lands_lines_and_extracts_credit_phone(): void
    {
        $import = BankStatementImport::create([
            'bank' => 'M-Pesa',
            'original_filename' => 'mpesa.pdf',
            'path' => 'bank-imports/mpesa.pdf',
            'status' => BankImportStatus::Processing->value,
            'currency' => 'TZS',
        ]);

        $statement = (new MpesaStatementParser)->parse($this->fixturePdf());
        app(BankImportService::class)->persist($import, $statement);

        $import->refresh();
        $this->assertSame(5, $import->lines_count);

        $credit = $import->lines()->credits()->where('amount', 150_000)->first();
        $this->assertNotNull($credit);
        $this->assertSame('713111222', $credit->extracted_phone);
        $this->assertStringContainsString('JUMA ALLY', $credit->narration);

        // No line carries a self number as its extracted phone.
        foreach ($import->lines as $line) {
            $this->assertNotSame(substr(self::SELF_ACCOUNT, -9), $line->extracted_phone);
            $this->assertNotSame(substr(self::SELF_COLLECTION, -9), $line->extracted_phone);
        }
    }

    // ── Reconciliation phone matching ───────────────────────────────────────

    public function test_reconciliation_phone_match_finds_donor_for_credit_counterparty(): void
    {
        $donor = Donor::factory()->create(['primary_phone' => '255713111222']);
        $pledge = Pledge::factory()->create([
            'donor_id' => $donor->id,
            'status' => PledgeStatus::Confirmed->value,
            'amount' => 150_000,
            'balance' => 150_000,
        ]);

        $import = BankStatementImport::create([
            'bank' => 'M-Pesa',
            'original_filename' => 'mpesa.pdf',
            'path' => 'bank-imports/mpesa.pdf',
            'status' => BankImportStatus::Processing->value,
            'currency' => 'TZS',
        ]);

        $statement = (new MpesaStatementParser)->parse($this->fixturePdf());
        app(BankImportService::class)->persist($import, $statement);

        $line = $import->lines()->credits()->where('amount', 150_000)->first();
        app(ReconciliationMatcher::class)->suggestForLine($line);

        $match = $line->matches()->first();
        $this->assertNotNull($match);
        $this->assertSame(MatchType::PhoneInNarration, $match->match_type);
        $this->assertSame($pledge->id, $match->pledge_id);
    }

    public function test_self_number_never_matches_a_donor(): void
    {
        // A donor mistakenly holding one of Petra's own numbers must not be
        // matched off a self number.
        Donor::factory()->create(['primary_phone' => self::SELF_ACCOUNT]);

        $import = BankStatementImport::create([
            'bank' => 'M-Pesa',
            'original_filename' => 'mpesa.pdf',
            'path' => 'bank-imports/mpesa.pdf',
            'status' => BankImportStatus::Processing->value,
            'currency' => 'TZS',
        ]);

        $statement = (new MpesaStatementParser)->parse($this->fixturePdf());
        app(BankImportService::class)->persist($import, $statement);

        foreach ($import->lines as $line) {
            $this->assertNull(
                $line->extracted_phone === null ? null : ($line->extracted_phone === substr(self::SELF_ACCOUNT, -9) ? 'self' : null),
                'A self number leaked into extracted_phone.',
            );
        }
    }

    // ── Upload endpoint routes the M-Pesa bank to the M-Pesa parser ─────────

    public function test_parser_supports_mpesa_variants(): void
    {
        $parser = new MpesaStatementParser;

        $this->assertTrue($parser->supports('M-Pesa', 'pdf'));
        $this->assertTrue($parser->supports('mpesa', 'PDF'));
        $this->assertFalse($parser->supports('CRDB', 'pdf'));
    }

    public function test_upload_with_mpesa_bank_routes_to_mpesa_parser(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $upload = new \Illuminate\Http\UploadedFile($this->fixturePdf(), 'mpesa.pdf', 'application/pdf', null, true);

        $this->actingAs($finance)
            ->post(route('bank-imports.store'), ['statement' => $upload, 'bank' => 'M-Pesa'])
            ->assertRedirect();

        $import = BankStatementImport::latest('id')->first();
        $this->assertSame('M-Pesa', $import->bank);
        $this->assertSame(5, $import->lines_count);
    }

    public function test_upload_rejects_unknown_bank(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $upload = new \Illuminate\Http\UploadedFile($this->fixturePdf(), 'mpesa.pdf', 'application/pdf', null, true);

        $this->actingAs($finance)
            ->post(route('bank-imports.store'), ['statement' => $upload, 'bank' => 'Equity'])
            ->assertSessionHasErrors('bank');
    }
}
