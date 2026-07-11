<?php

namespace Database\Seeders;

use App\Models\BankStatementImport;
use App\Models\DonationForm;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use App\Services\Bank\BankImportService;
use App\Services\Bank\ParsedLine;
use App\Services\Bank\ParsedStatement;
use App\Services\Bank\ReconciliationMatcher;
use Illuminate\Database\Seeder;

/**
 * Additive demo import built through the same persistence + matching pipeline
 * as a real upload (injected via the parser seam). Lines are crafted against
 * the seeded donors/forms/pledges so every matching rule fires:
 *   - a PETRA reference quoted in the narration  -> PetraReference
 *   - a known donor phone in a C2BMPESA line     -> PhoneInNarration
 *   - a payer name matching an overdue pledge    -> NameAmountDate
 *   - an anonymous cash deposit                  -> stays Unmatched
 *   - a debit charge line                        -> ignored by the matcher
 */
class BankImportSeeder extends Seeder
{
    public function run(): void
    {
        if (BankStatementImport::count() > 0) {
            return; // already seeded
        }

        $finance = User::where('email', 'finance@petraelderlycentre.or.tz')->first() ?? User::first();
        $form = DonationForm::where('reference', 'PETRA-2026-000002')->first()
            ?? DonationForm::first();
        $phoneDonor = Donor::whereNotNull('primary_phone')->whereHas('pledges')->first()
            ?? Donor::whereNotNull('primary_phone')->first();
        $overduePledge = Pledge::outstanding()->with('donor')->whereNotNull('expected_date')->first();

        $opening = 12_500_000.00;
        $bal = $opening;
        $lines = [];
        $row = 0;
        $push = function (string $date, ?string $ref, string $narr, bool $credit, float $amount) use (&$lines, &$bal, &$row) {
            $bal = round($bal + ($credit ? $amount : -$amount), 2);
            $lines[] = new ParsedLine(++$row, $date, $date, $ref, $narr, $credit, $amount, $bal);
        };

        // 1) Donor quoted their PETRA reference (rule 1).
        if ($form) {
            $push('2026-07-02', 'FT26183AAA11\BNK',
                "Funds Transfer From {$form->donor_name} REF:19c0aa11bb22cc33 AGENCY FT FROM {$form->donor_name} TO PETRA ELDERLY HOME {$form->reference} donation N/A",
                true, (float) $form->amount);
        }

        // 2) M-Pesa style credit carrying a known donor phone (rule 3).
        if ($phoneDonor) {
            $msisdn = '255'.substr(preg_replace('/\D+/', '', $phoneDonor->primary_phone), -9);
            $push('2026-07-03', 'FT26184BBB22\BNK',
                "C2BMPESA DEPOSIT FROM {$msisdn} TO ACC 0150XXXXXX PETRA ELDERLY HOME mchango N/A",
                true, 150_000.00);
        }

        // 3) Payer name matches an overdue pledge donor + exact balance (rule 4).
        if ($overduePledge && $overduePledge->donor) {
            $push('2026-07-04', 'FT26185CCC33\BNK',
                'Funds Transfer From '.strtoupper($overduePledge->donor->name).' REF:19c0dd44ee55ff66 SIMAPP FT FROM '
                .strtoupper($overduePledge->donor->name).' TO PETRA ELDERLY HOME ahadi yangu N/A',
                true, (float) $overduePledge->balance);
        }

        // 4) Anonymous cash deposit — no key, stays unmatched (workflow 4).
        $push('2026-07-05', 'TT26186DDD44\JNI',
            'Cash DepositCASH DEPOSIT BY WELL WISHER PETRA ELDERLY HOME Cash Teller DONE AT TZ0014292',
            true, 75_000.00);

        // 5) A bank charge debit — the matcher only looks at credits.
        $push('2026-07-05', 'FT26186EEE55\CHG',
            'VAT ON CHARGES AC-TZS0150XXXXXX', false, 11_800.00);

        $statement = new ParsedStatement(
            accountNo: '0150999888777',
            oldAccountNo: null,
            currency: 'TZS',
            statementDate: '2026-07-06',
            periodStart: '2026-07-01',
            periodEnd: '2026-07-05',
            openingBalance: $opening,
            closingBalance: $bal,
            totalDebit: 11_800.00,
            totalCredit: round(array_sum(array_map(fn ($l) => $l->isCredit ? $l->amount : 0, $lines)), 2),
            lines: $lines,
        );

        $import = BankStatementImport::create([
            'bank' => 'CRDB',
            'original_filename' => 'CRDB-demo-statement-July.pdf',
            'path' => 'bank-imports/demo.pdf',
            'status' => \App\Enum\BankImportStatus::Processing->value,
            'imported_by' => $finance?->id,
        ]);

        app(BankImportService::class)->persist($import, $statement);
        app(ReconciliationMatcher::class)->suggestFor($import);
    }
}
