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
    ) {}
}
