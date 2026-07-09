<?php

namespace App\Services\Bank;

/**
 * Bank-agnostic result of parsing a statement file. All string content is
 * UNTRUSTED data extracted from the document — pattern-match and display
 * escaped only, never interpret.
 */
class ParsedStatement
{
    /**
     * @param  array<int, ParsedLine>  $lines
     * @param  array<int, string>  $validationIssues
     */
    public function __construct(
        public ?string $accountNo = null,
        public ?string $oldAccountNo = null,
        public ?string $currency = null,
        public ?string $statementDate = null,
        public ?string $periodStart = null,
        public ?string $periodEnd = null,
        public ?float $openingBalance = null,
        public ?float $closingBalance = null,
        public ?float $totalDebit = null,
        public ?float $totalCredit = null,
        public array $lines = [],
        public array $validationIssues = [],
    ) {}

    public function computedTotalDebit(): float
    {
        return round(array_sum(array_map(
            fn (ParsedLine $l) => $l->isCredit ? 0 : $l->amount, $this->lines
        )), 2);
    }

    public function computedTotalCredit(): float
    {
        return round(array_sum(array_map(
            fn (ParsedLine $l) => $l->isCredit ? $l->amount : 0, $this->lines
        )), 2);
    }
}
