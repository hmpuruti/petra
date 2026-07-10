<?php

namespace App\Services\Bank;

use RuntimeException;

/**
 * Positional-text parser for CRDB PDF statements, built against a real
 * statement sample. Layout (x positions from the PDF text operators):
 *
 *   [~26] TXN DATE   [~89] VALUE DATE   [~145] REFERENCE (wraps!)
 *   [~225] DETAILS (multi-line, wraps above AND below the spine line)
 *   right-aligned amounts: DEBIT ends < 400, CREDIT 400–490, BALANCE > 490
 *
 * A "spine" line carries two DD-MM-YYYY dates plus at least one amount; the
 * narration and reference fragments between one spine and the next belong to
 * that transaction. Every extracted string is UNTRUSTED document data.
 */
class CrdbStatementParser implements StatementParser
{
    protected const DEBIT_MAX_X = 400;

    protected const CREDIT_MAX_X = 490;

    protected const REF_COL_MIN_X = 130;

    protected const REF_COL_MAX_X = 215;

    protected const DETAILS_COL_MIN_X = 215;

    protected const DETAILS_COL_MAX_X = 330;

    public function supports(string $bank, string $extension): bool
    {
        return strtoupper($bank) === 'CRDB' && strtolower($extension) === 'pdf';
    }

    public function parse(string $path): ParsedStatement
    {
        $raw = @file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("Cannot read statement file: {$path}");
        }

        $pages = $this->extractPages($raw);
        if (empty($pages)) {
            throw new RuntimeException('No readable text found in the PDF — is this a scanned statement?');
        }

        $statement = new ParsedStatement;
        $this->parseHeader($pages[0], $statement);

        [$lines, $issues] = $this->parseTransactions($pages, $statement);
        $statement->lines = $lines;
        $statement->validationIssues = array_merge($statement->validationIssues, $issues);

        $this->validateTotals($statement);

        return $statement;
    }

    // ── PDF text extraction ─────────────────────────────────────────────────

    /**
     * @return array<int, array<int, array{y: float, items: array<int, array{x: float, text: string}>}>>
     *                                                                                                   pages -> ordered lines -> positioned fragments
     */
    protected function extractPages(string $raw): array
    {
        $pages = [];

        if (! preg_match_all('/stream\r?\n(.*?)endstream/s', $raw, $streams)) {
            return $pages;
        }

        foreach ($streams[1] as $stream) {
            $content = @gzuncompress($stream);
            if ($content === false) {
                $content = $stream; // may already be uncompressed
            }
            if (! str_contains($content, 'BT') || (! str_contains($content, 'Tj') && ! str_contains($content, 'TJ'))) {
                continue;
            }

            $items = $this->tokenize($content);
            if (empty($items)) {
                continue;
            }

            $pages[] = $this->groupIntoLines($items);
        }

        return $pages;
    }

    /**
     * @return array<int, array{x: float, y: float, text: string}>
     */
    protected function tokenize(string $content): array
    {
        $items = [];
        $x = 0.0;
        $y = 0.0;

        $pattern = '/'
            .'(?<str>\((?:\\\\.|[^()\\\\])*\))\s*Tj'
            .'|(?<arr>\[(?:\((?:\\\\.|[^()\\\\])*\)|[^\]])*\])\s*TJ'
            .'|(?<tm>[-\d.]+\s+[-\d.]+\s+[-\d.]+\s+[-\d.]+\s+(?<tmx>[-\d.]+)\s+(?<tmy>[-\d.]+))\s+Tm'
            .'|(?<td>(?<tdx>[-\d.]+)\s+(?<tdy>[-\d.]+))\s+T[dD]'
            .'/s';

        if (! preg_match_all($pattern, $content, $tokens, PREG_SET_ORDER)) {
            return $items;
        }

        foreach ($tokens as $tok) {
            if (! empty($tok['tm'])) {
                $x = (float) $tok['tmx'];
                $y = (float) $tok['tmy'];
            } elseif (! empty($tok['td'])) {
                $x += (float) $tok['tdx'];
                $y += (float) $tok['tdy'];
            } elseif (! empty($tok['str'])) {
                $items[] = ['x' => $x, 'y' => $y, 'text' => $this->unescape(substr($tok['str'], 1, -1))];
            } elseif (! empty($tok['arr'])) {
                preg_match_all('/\((?:\\\\.|[^()\\\\])*\)/s', $tok['arr'], $parts);
                $text = implode('', array_map(fn ($p) => $this->unescape(substr($p, 1, -1)), $parts[0]));
                $items[] = ['x' => $x, 'y' => $y, 'text' => $text];
            }
        }

        return $items;
    }

    protected function unescape(string $s): string
    {
        return preg_replace_callback('/\\\\(n|r|t|b|f|\(|\)|\\\\|[0-7]{1,3})/', function ($m) {
            return match ($m[1]) {
                'n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\x0C",
                '(' => '(', ')' => ')', '\\' => '\\',
                default => chr(octdec($m[1])),
            };
        }, $s);
    }

    /**
     * @param  array<int, array{x: float, y: float, text: string}>  $items
     * @return array<int, array{y: float, items: array<int, array{x: float, text: string}>}>
     */
    protected function groupIntoLines(array $items): array
    {
        usort($items, fn ($a, $b) => ($b['y'] <=> $a['y']) ?: ($a['x'] <=> $b['x']));

        $lines = [];
        $current = null;

        foreach ($items as $item) {
            if ($current === null || abs($item['y'] - $current['y']) > 2) {
                if ($current !== null) {
                    $lines[] = $current;
                }
                $current = ['y' => $item['y'], 'items' => []];
            }
            $current['items'][] = ['x' => $item['x'], 'text' => $item['text']];
        }
        if ($current !== null) {
            $lines[] = $current;
        }

        foreach ($lines as &$line) {
            usort($line['items'], fn ($a, $b) => $a['x'] <=> $b['x']);
        }

        return $lines;
    }

    // ── Header ──────────────────────────────────────────────────────────────

    protected function parseHeader(array $page, ParsedStatement $statement): void
    {
        $text = $this->pageText($page);

        $statement->accountNo = $this->firstMatch('/Account No\s+(\d{6,20})/', $text);
        $statement->oldAccountNo = $this->firstMatch('/Old Account No\s+([0-9A-Z]{6,20})/', $text);
        $statement->currency = $this->firstMatch('/Currency\s+([A-Z]{3})/', $text) ?? 'TZS';
        $statement->statementDate = $this->toIsoDate($this->firstMatch('/Statement Date\s*:?\s+(\d{2}-\d{2}-\d{4})/', $text));

        if (preg_match('/Statement Period:?\s+(\d{2}-\d{2}-\d{4})\s+to\s+(\d{2}-\d{2}-\d{4})/', $text, $m)) {
            $statement->periodStart = $this->toIsoDate($m[1]);
            $statement->periodEnd = $this->toIsoDate($m[2]);
        }

        $statement->openingBalance = $this->toAmount($this->firstMatch('/Opening Balance\s+(-?[\d,]+\.\d{2})/', $text));
        $statement->closingBalance = $this->toAmount($this->firstMatch('/Closing Balance\s+(-?[\d,]+\.\d{2})/', $text));
        $statement->totalDebit = $this->toAmount($this->firstMatch('/Total Debit\s+(-?[\d,]+\.\d{2})/', $text));
        $statement->totalCredit = $this->toAmount($this->firstMatch('/Total Credit\s+(-?[\d,]+\.\d{2})/', $text));

        foreach (['accountNo' => 'account number', 'openingBalance' => 'opening balance', 'closingBalance' => 'closing balance'] as $prop => $label) {
            if ($statement->{$prop} === null) {
                $statement->validationIssues[] = "Header field missing: {$label}.";
            }
        }
    }

    protected function pageText(array $page): string
    {
        return implode("\n", array_map(
            fn ($line) => implode(' ', array_column($line['items'], 'text')),
            $page,
        ));
    }

    // ── Transactions ────────────────────────────────────────────────────────

    /**
     * Reference fragments starting a NEW bank reference (vs a wrapped
     * continuation like "T" or "NK").
     */
    protected const NEW_REF_PATTERN = '/^(FT|TT)\d{2}/';

    /**
     * Narration fragments that begin a NEW transaction's block (channel
     * prefixes observed on the real statement).
     */
    protected const BLOCK_START_PATTERN = '/^(Funds Transfer (From|To)|ESB TIPS$|CRDB DEPOSIT|Cash Deposit|C2BMPESA|POS |ATM |VAT ON|CHARGE|EXCISE|SALARY|LOAN )/';

    /**
     * @return array{0: array<int, ParsedLine>, 1: array<int, string>}
     */
    protected function parseTransactions(array $pages, ParsedStatement $statement): array
    {
        $lines = [];
        $issues = [];
        $rowNo = 0;
        $previousBalance = $statement->openingBalance;

        $pendingRef = '';
        $pendingNarration = [];
        /** @var ?ParsedLine $currentRow row still receiving post-spine fragments */
        $currentRow = null;

        foreach ($pages as $page) {
            $inTable = false;

            foreach ($page as $line) {
                $joined = trim(implode(' ', array_column($line['items'], 'text')));

                // Gate to the transaction table: start after the per-page column
                // header, stop at the footer. Everything outside is header noise.
                if (! $inTable) {
                    if (str_contains($joined, 'VALUE DATE') && str_contains($joined, 'REFERENCE')) {
                        $inTable = true;
                    }

                    continue;
                }
                if (preg_match('/^(Kindly examine|CLEAR BALANCE|BOOK BALANCE AS ON|END OF STATEMENT|CRDB Bank PLC)/i', $joined)) {
                    break;
                }
                if ($joined === 'DATE' || $joined === '') {
                    continue;
                }

                $spine = $this->asSpine($line);

                if ($spine !== null) {
                    $rowNo++;

                    // Inline fragments on the spine line belong to this row.
                    foreach ($line['items'] as $item) {
                        if ($item['x'] >= self::REF_COL_MIN_X && $item['x'] < self::REF_COL_MAX_X) {
                            $pendingRef .= trim($item['text']);
                        } elseif ($item['x'] >= self::DETAILS_COL_MIN_X && $item['x'] < self::DETAILS_COL_MAX_X) {
                            $pendingNarration[] = trim($item['text']);
                        }
                    }

                    $parsed = new ParsedLine(
                        rowNo: $rowNo,
                        txnDate: $spine['txn_date'],
                        valueDate: $spine['value_date'],
                        bankRef: $this->cleanRef($pendingRef),
                        narration: trim(implode(' ', array_filter($pendingNarration))),
                        isCredit: $spine['is_credit'],
                        amount: $spine['amount'],
                        balance: $spine['balance'],
                    );

                    // Running-balance check: delta must equal the signed amount.
                    if ($parsed->balance !== null && $previousBalance !== null) {
                        $expected = round($previousBalance + ($parsed->isCredit ? $parsed->amount : -$parsed->amount), 2);
                        if (abs($expected - $parsed->balance) > 0.01) {
                            $issues[] = "Row {$rowNo} ({$parsed->txnDate}): running balance {$parsed->balance} does not equal previous balance {$previousBalance} "
                                .($parsed->isCredit ? '+' : '-')." {$parsed->amount} (expected {$expected}).";
                        }
                    }
                    $previousBalance = $parsed->balance ?? $previousBalance;

                    $lines[] = $parsed;
                    $currentRow = $parsed;
                    $pendingRef = '';
                    $pendingNarration = [];

                    continue;
                }

                // Fragment line: decide whether it continues the current row
                // (wrapped ref / trailing narration) or starts the next block.
                $refFrag = '';
                $detailFrags = [];
                foreach ($line['items'] as $item) {
                    if ($item['x'] >= self::REF_COL_MIN_X && $item['x'] < self::REF_COL_MAX_X) {
                        $refFrag .= trim($item['text']);
                    } elseif ($item['x'] >= self::DETAILS_COL_MIN_X && $item['x'] < self::DETAILS_COL_MAX_X) {
                        $detailFrags[] = trim($item['text']);
                    }
                }

                $startsNewBlock = ($refFrag !== '' && preg_match(self::NEW_REF_PATTERN, $refFrag))
                    || ($detailFrags !== [] && preg_match(self::BLOCK_START_PATTERN, $detailFrags[0]));

                if ($startsNewBlock) {
                    $currentRow = null;
                }

                if ($currentRow !== null) {
                    if ($refFrag !== '') {
                        $currentRow->bankRef = ($currentRow->bankRef ?? '').$refFrag;
                    }
                    if ($detailFrags !== []) {
                        $currentRow->narration = trim($currentRow->narration.' '.implode(' ', $detailFrags));
                    }
                } else {
                    $pendingRef .= $refFrag;
                    array_push($pendingNarration, ...$detailFrags);
                }
            }

            // Blocks never span pages (headers repeat); drop stragglers.
            $pendingRef = '';
            $pendingNarration = [];
            $currentRow = null;
        }

        return [$lines, $issues];
    }

    /**
     * Spine = two DD-MM-YYYY dates + at least one right-aligned amount.
     *
     * @return array{txn_date: string, value_date: ?string, is_credit: bool, amount: float, balance: ?float}|null
     */
    protected function asSpine(array $line): ?array
    {
        $dates = [];
        $amounts = [];

        foreach ($line['items'] as $item) {
            $t = trim($item['text']);
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $t) && $item['x'] < self::REF_COL_MIN_X) {
                $dates[] = $t;
            } elseif (preg_match('/^-?[\d,]+\.\d{2}$/', $t) && $item['x'] >= self::DETAILS_COL_MAX_X) {
                $amounts[] = ['x' => $item['x'], 'value' => $this->toAmount($t)];
            }
        }

        if (count($dates) < 2 || count($amounts) < 1) {
            return null;
        }

        $debit = null;
        $credit = null;
        $balance = null;
        foreach ($amounts as $a) {
            if ($a['x'] < self::DEBIT_MAX_X) {
                $debit = $a['value'];
            } elseif ($a['x'] < self::CREDIT_MAX_X) {
                $credit = $a['value'];
            } else {
                $balance = $a['value'];
            }
        }

        if ($debit === null && $credit === null) {
            return null; // balance-only line (e.g. summary row)
        }

        return [
            'txn_date' => $this->toIsoDate($dates[0]),
            'value_date' => $this->toIsoDate($dates[1] ?? null),
            'is_credit' => $credit !== null,
            'amount' => $credit ?? $debit,
            'balance' => $balance,
        ];
    }

    protected function cleanRef(string $ref): ?string
    {
        $ref = preg_replace('/\s+/', '', $ref);

        return $ref === '' ? null : $ref;
    }

    // ── Validation ──────────────────────────────────────────────────────────

    protected function validateTotals(ParsedStatement $statement): void
    {
        $computedDebit = $statement->computedTotalDebit();
        $computedCredit = $statement->computedTotalCredit();

        if ($statement->totalDebit !== null && abs($computedDebit - $statement->totalDebit) > 0.01) {
            $statement->validationIssues[] = "Computed debit total {$computedDebit} does not match statement header total {$statement->totalDebit}.";
        }

        if ($statement->totalCredit !== null && abs($computedCredit - $statement->totalCredit) > 0.01) {
            $statement->validationIssues[] = "Computed credit total {$computedCredit} does not match statement header total {$statement->totalCredit}.";
        }

        if ($statement->openingBalance !== null && $statement->closingBalance !== null) {
            $expectedClosing = round($statement->openingBalance + $computedCredit - $computedDebit, 2);
            if (abs($expectedClosing - $statement->closingBalance) > 0.01) {
                $statement->validationIssues[] = "Opening balance {$statement->openingBalance} + credits - debits = {$expectedClosing}, but the statement closes at {$statement->closingBalance}.";
            }
        }
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    protected function firstMatch(string $pattern, string $text): ?string
    {
        return preg_match($pattern, $text, $m) ? trim($m[1]) : null;
    }

    protected function toIsoDate(?string $ddmmyyyy): ?string
    {
        if (! $ddmmyyyy || ! preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $ddmmyyyy, $m)) {
            return null;
        }

        return "{$m[3]}-{$m[2]}-{$m[1]}";
    }

    protected function toAmount(?string $formatted): ?float
    {
        if ($formatted === null) {
            return null;
        }

        return (float) str_replace(',', '', $formatted);
    }
}
