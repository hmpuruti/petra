<?php

namespace App\Services\Bank;

class ParsedLine
{
    public function __construct(
        public int $rowNo,
        public string $txnDate,       // Y-m-d
        public ?string $valueDate,    // Y-m-d
        public ?string $bankRef,
        public string $narration,     // untrusted free text
        public bool $isCredit,
        public float $amount,
        public ?float $balance,
        // Parser-extracted matching keys. When a parser already knows the donor
        // phone / payer name from the row's structure (M-Pesa), it sets these so
        // BankImportService does not have to re-mine them from the narration.
        public ?string $phone = null,
        public ?string $name = null,
        // Source-channel classification (M-Pesa exports): 'mpesa', 'tips',
        // 'paybill', 'internal'. On TIPS rows the sender institution label rides
        // in $institution; $name stays null unless a person-name is *also*
        // present, so an institution can never be treated as a donor name.
        public ?string $channel = null,
        public ?string $institution = null,
    ) {}
}
