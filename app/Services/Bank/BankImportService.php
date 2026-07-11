<?php

namespace App\Services\Bank;

use App\Enum\BankImportFormat;
use App\Enum\BankImportStatus;
use App\Enum\BankLineStatus;
use App\Enum\LineDirection;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Models\User;
use App\Support\MpesaNumbers;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Upload -> parse -> persist -> dedupe -> extract matching keys -> suggest.
 * Parser-agnostic: CRDB PDF today, the M-Pesa parser slots in via the
 * StatementParser contract. Imports are preserved verbatim; validation
 * failures flag the import NeedsReview but never block or mutate data.
 */
class BankImportService
{
    public function __construct(
        protected CrdbStatementParser $crdbParser,
        protected MpesaStatementParser $mpesaParser,
        protected ReconciliationMatcher $matcher,
    ) {}

    public function import(UploadedFile $file, User $importer, string $bank = 'CRDB'): BankStatementImport
    {
        $path = $file->store('bank-imports');

        $import = BankStatementImport::create([
            'bank' => $bank,
            'format' => BankImportFormat::Pdf->value,
            'original_filename' => $file->getClientOriginalName(),
            'path' => $path,
            'status' => BankImportStatus::Processing->value,
            'imported_by' => $importer->id,
        ]);

        try {
            $statement = $this->parserFor($bank, $file->getClientOriginalExtension())
                ->parse($file->getRealPath());
        } catch (Throwable $e) {
            $import->update([
                'status' => BankImportStatus::Failed->value,
                'validation_issues' => ['Parse failure: '.$e->getMessage()],
            ]);

            return $import;
        }

        $this->persist($import, $statement);
        $this->matcher->suggestFor($import);

        return $import->fresh();
    }

    /**
     * Persist an already-parsed statement (also used by seeds/tests — the
     * seam that keeps parsing and persistence independent).
     */
    public function persist(BankStatementImport $import, ParsedStatement $statement): BankStatementImport
    {
        DB::transaction(function () use ($import, $statement) {
            $duplicates = 0;

            foreach ($statement->lines as $line) {
                $hash = BankStatementLine::hashFor(
                    $line->bankRef,
                    $line->txnDate,
                    number_format($line->amount, 2, '.', ''),
                    $line->isCredit ? LineDirection::Credit->value : LineDirection::Debit->value,
                );

                $existing = BankStatementLine::where('dedupe_hash', $hash)
                    ->where('bank_statement_import_id', '!=', $import->id)
                    ->first();

                $record = BankStatementLine::create([
                    'bank_statement_import_id' => $import->id,
                    'row_no' => $line->rowNo,
                    'txn_date' => $line->txnDate,
                    'value_date' => $line->valueDate,
                    'bank_ref' => $line->bankRef,
                    'narration' => $line->narration,
                    'direction' => $line->isCredit ? LineDirection::Credit->value : LineDirection::Debit->value,
                    'amount' => $line->amount,
                    'balance' => $line->balance,
                    'extracted_reference' => $this->extractPetraReference($line->narration),
                    'extracted_phone' => $this->phoneFor($line),
                    'source_channel' => $line->channel,
                    'counterparty_name' => $this->nameFor($line),
                    'counterparty_institution' => $line->institution,
                    'dedupe_hash' => $hash,
                    'status' => $existing
                        ? BankLineStatus::Duplicate->value
                        : BankLineStatus::Unmatched->value,
                    'duplicate_of_line_id' => $existing?->id,
                ]);

                if ($existing) {
                    $duplicates++;
                }
            }

            $issues = $statement->validationIssues;

            $import->update([
                'account_no' => $statement->accountNo,
                'old_account_no' => $statement->oldAccountNo,
                'currency' => $statement->currency ?? 'TZS',
                'statement_date' => $statement->statementDate,
                'period_start' => $statement->periodStart,
                'period_end' => $statement->periodEnd,
                'opening_balance' => $statement->openingBalance,
                'closing_balance' => $statement->closingBalance,
                'total_debit' => $statement->totalDebit,
                'total_credit' => $statement->totalCredit,
                'computed_total_debit' => $statement->computedTotalDebit(),
                'computed_total_credit' => $statement->computedTotalCredit(),
                'lines_count' => count($statement->lines),
                'duplicates_count' => $duplicates,
                'validation_issues' => $issues ?: null,
                'status' => $issues
                    ? BankImportStatus::NeedsReview->value
                    : BankImportStatus::Processed->value,
            ]);
        });

        return $import;
    }

    protected function parserFor(string $bank, string $extension): StatementParser
    {
        if ($this->crdbParser->supports($bank, $extension)) {
            return $this->crdbParser;
        }

        if ($this->mpesaParser->supports($bank, $extension)) {
            return $this->mpesaParser;
        }

        throw new \RuntimeException("No parser available for {$bank} .{$extension} statements yet.");
    }

    /**
     * PETRA-YYYY-NNNNNN quoted by the donor in the payment free text.
     */
    public function extractPetraReference(string $narration): ?string
    {
        if (preg_match('/PETRA[-\s]?(\d{4})[-\s]?(\d{4,6})/i', $narration, $m)) {
            return sprintf('PETRA-%s-%06d', $m[1], (int) $m[2]);
        }

        return null;
    }

    /**
     * The donor phone for a parsed line. A parser that already knows the phone
     * from the row structure (M-Pesa) supplies it; otherwise fall back to mining
     * the narration (CRDB). Petra's own M-Pesa numbers are never a donor phone.
     */
    protected function phoneFor(ParsedLine $line): ?string
    {
        $phone = $line->phone ?? $this->extractPhone($line->narration);

        return ($phone !== null && MpesaNumbers::isSelf($phone)) ? null : $phone;
    }

    /**
     * The counterparty person-name a parser extracted from the row structure.
     * Never a self number in name form — mirrors the phone guard so Petra's own
     * numbers can never be persisted as a donor name.
     */
    protected function nameFor(ParsedLine $line): ?string
    {
        $name = $line->name;

        return ($name !== null && MpesaNumbers::isSelf($name)) ? null : $name;
    }

    /**
     * Tanzanian MSISDN in the narration, normalised to its last 9 digits.
     */
    public function extractPhone(string $narration): ?string
    {
        if (preg_match('/\b(?:255|0)([67]\d{8})\b/', $narration, $m)) {
            return $m[1];
        }

        return null;
    }
}
