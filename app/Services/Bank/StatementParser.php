<?php

namespace App\Services\Bank;

/**
 * Contract for statement parsers. CRDB PDF today; the M-Pesa statement parser
 * plugs in here when a sample is available.
 */
interface StatementParser
{
    public function supports(string $bank, string $extension): bool;

    public function parse(string $path): ParsedStatement;
}
