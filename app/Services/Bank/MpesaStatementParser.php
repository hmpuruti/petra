<?php

namespace App\Services\Bank;

use App\Support\MpesaNumbers;
use RuntimeException;

/**
 * Positional-text parser for M-Pesa PDF statements (the "transactions" export
 * variant), built against a real statement sample. Layout (x positions from the
 * PDF text operators):
 *
 *   [~32] TRANSACTION DATE (DD-MM-YYYY hh:mmAM/PM)   [~121] FROM   [~210] TO
 *   [~300] TRANSACTION AMOUNT (Tsh)   [~389] BALANCE (Tsh)   [~478] DESCRIPTION
 *
 * The text layer uses a two-byte subset font whose low glyph byte decodes as
 * chr(byte + 29) (e.g. the header "M-Pesa Statement"); the high byte is 0x00
 * and is dropped. A "spine" line carries the transaction datetime plus its
 * FROM/TO/amount; DESCRIPTION fragments wrap across the following lines and
 * belong to that transaction. Rows are NEWEST-FIRST, so the running-balance
 * check walks in reverse chronological order.
 *
 * Direction is config-driven: TO is one of Petra's own numbers and FROM is not
 * -> CREDIT (money in / donation candidate); FROM is a self number -> DEBIT;
 * FROM == TO == self (e.g. a "Pay Bill Charge" fee row sharing the parent
 * timestamp) -> DEBIT fee line. Every extracted string is UNTRUSTED document
 * data — pattern-match and display escaped only, never interpret.
 */
class MpesaStatementParser implements StatementParser
{
    protected const COL_DATE_MAX_X = 95;

    protected const COL_FROM_MIN_X = 100;

    protected const COL_FROM_MAX_X = 185;

    protected const COL_TO_MIN_X = 185;

    protected const COL_TO_MAX_X = 275;

    protected const COL_AMOUNT_MIN_X = 280;

    protected const COL_AMOUNT_MAX_X = 370;

    protected const COL_BALANCE_MIN_X = 370;

    protected const COL_BALANCE_MAX_X = 465;

    protected const COL_DESC_MIN_X = 465;

    // A wrapped description continuation sits ~10pt below the previous line;
    // anything farther down in the description column is footer text (e.g. the
    // page number), not part of the row.
    protected const WRAP_MAX_GAP_Y = 14.0;

    public function supports(string $bank, string $extension): bool
    {
        return in_array(strtoupper($bank), ['MPESA', 'M-PESA'], true)
            && strtolower($extension) === 'pdf';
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
        $this->parseHeader($pages, $statement);

        [$lines, $issues] = $this->parseTransactions($pages);
        $statement->lines = $lines;
        $statement->validationIssues = array_merge($statement->validationIssues, $issues);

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
                $items[] = ['x' => $x, 'y' => $y, 'text' => $this->decodeGlyphs($this->unescape(substr($tok['str'], 1, -1)))];
            } elseif (! empty($tok['arr'])) {
                preg_match_all('/\((?:\\\\.|[^()\\\\])*\)/s', $tok['arr'], $parts);
                $text = implode('', array_map(fn ($p) => $this->unescape(substr($p, 1, -1)), $parts[0]));
                $items[] = ['x' => $x, 'y' => $y, 'text' => $this->decodeGlyphs($text)];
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
     * Decode the two-byte subset-font glyph stream: each character is a
     * big-endian pair whose high byte is 0x00; the low byte + 29 gives the
     * ASCII code (so glyph 0x13 -> '0', 0x50 -> 'P', etc.).
     */
    protected function decodeGlyphs(string $s): string
    {
        $out = '';
        $len = strlen($s);
        for ($k = 0; $k < $len; $k += 2) {
            $lo = ord($s[$k + 1] ?? "\0");
            $out .= chr(($lo + 29) & 0xFF);
        }

        return $out;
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

    /**
     * This export variant carries no account/period header in its text layer —
     * only the column titles. The account number is Petra's configured M-Pesa
     * number; the period is derived from the transactions themselves.
     *
     * @param  array<int, array<int, array{y: float, items: array<int, array{x: float, text: string}>}>>  $pages
     */
    protected function parseHeader(array $pages, ParsedStatement $statement): void
    {
        $statement->currency = 'TZS';
        $statement->accountNo = MpesaNumbers::selfNumbers()[0] ?? null;
    }

    // ── Transactions ────────────────────────────────────────────────────────

    /**
     * @param  array<int, array<int, array{y: float, items: array<int, array{x: float, text: string}>}>>  $pages
     * @return array{0: array<int, ParsedLine>, 1: array<int, string>}
     */
    protected function parseTransactions(array $pages): array
    {
        /** @var array<int, array{date: string, from: ?string, to: ?string, amount: float, balance: ?float, desc: array<int, string>}> $rows */
        $rows = [];
        /** @var ?int $currentIndex row still receiving wrapped DESCRIPTION fragments */
        $currentIndex = null;
        /** @var ?float $lastY y of the last line joined into the current row */
        $lastY = null;
        $inTable = false;

        foreach ($pages as $page) {
            foreach ($page as $line) {
                $joined = trim(implode(' ', array_column($line['items'], 'text')));

                if (! $inTable) {
                    if (str_contains($joined, 'Transaction Date') && str_contains($joined, 'Description')) {
                        $inTable = true;
                    }

                    continue;
                }

                $spine = $this->asSpine($line);

                if ($spine !== null) {
                    $rows[] = $spine;
                    $currentIndex = array_key_last($rows);
                    $lastY = $line['y'];

                    continue;
                }

                // Description-column fragment: wraps onto the current row.
                $descFrags = [];
                foreach ($line['items'] as $item) {
                    if ($item['x'] >= self::COL_DESC_MIN_X) {
                        $text = trim($item['text']);
                        if ($text !== '') {
                            $descFrags[] = $text;
                        }
                    }
                }

                if ($descFrags !== [] && $currentIndex !== null) {
                    if ($lastY !== null && $lastY - $line['y'] > self::WRAP_MAX_GAP_Y) {
                        $currentIndex = null;
                    } else {
                        array_push($rows[$currentIndex]['desc'], ...$descFrags);
                        $lastY = $line['y'];
                    }
                }
            }

            // A wrapped block never spans a page break (headers repeat).
            $currentIndex = null;
        }

        return $this->buildLines($rows);
    }

    /**
     * Spine = a transaction datetime in the DATE column plus at least a FROM or
     * TO number. Returns the raw column values; direction/amount interpretation
     * happens once all wrapped fragments are collected.
     *
     * @return array{date: string, from: ?string, to: ?string, amount: float, balance: ?float, desc: array<int, string>}|null
     */
    protected function asSpine(array $line): ?array
    {
        $date = null;
        $from = null;
        $to = null;
        $amount = null;
        $balance = null;
        $desc = [];

        foreach ($line['items'] as $item) {
            $x = $item['x'];
            $t = trim($item['text']);
            if ($t === '') {
                continue;
            }

            if ($x < self::COL_DATE_MAX_X && preg_match('/^\d{2}-\d{2}-\d{4} \d{2}:\d{2}[AP]M$/', $t)) {
                $date = $t;
            } elseif ($x >= self::COL_FROM_MIN_X && $x < self::COL_FROM_MAX_X && preg_match('/^\d{5,15}$/', $t)) {
                $from = $t;
            } elseif ($x >= self::COL_TO_MIN_X && $x < self::COL_TO_MAX_X && preg_match('/^\d{5,15}$/', $t)) {
                $to = $t;
            } elseif ($x >= self::COL_AMOUNT_MIN_X && $x < self::COL_AMOUNT_MAX_X && preg_match('/^[\d,]+(?:\.\d+)?$/', $t)) {
                $amount = $this->toAmount($t);
            } elseif ($x >= self::COL_BALANCE_MIN_X && $x < self::COL_BALANCE_MAX_X && preg_match('/^-?[\d,]+(?:\.\d+)?$/', $t)) {
                $balance = $this->toAmount($t);
            } elseif ($x >= self::COL_DESC_MIN_X) {
                $desc[] = $t;
            }
        }

        if ($date === null || ($from === null && $to === null) || $amount === null) {
            return null;
        }

        return [
            'date' => $date,
            'from' => $from,
            'to' => $to,
            'amount' => $amount,
            'balance' => $balance,
            'desc' => $desc,
        ];
    }

    /**
     * Turn collected rows into ParsedLine value objects and run the reverse-
     * order running-balance check (rows are newest-first on the statement).
     *
     * @param  array<int, array{date: string, from: ?string, to: ?string, amount: float, balance: ?float, desc: array<int, string>}>  $rows
     * @return array{0: array<int, ParsedLine>, 1: array<int, string>}
     */
    protected function buildLines(array $rows): array
    {
        $lines = [];
        $issues = [];
        $rowNo = 0;

        foreach ($rows as $row) {
            $rowNo++;
            $isCredit = $this->isCredit($row['from'], $row['to']);
            $counterparty = $this->counterparty($row['from'], $row['to']);
            $channel = $this->classifyChannel($row['from'], $row['to'], $counterparty, $row['desc']);
            $institution = $channel === 'tips' ? $this->extractInstitution($row['desc']) : null;

            $lines[] = new ParsedLine(
                rowNo: $rowNo,
                txnDate: $this->toIsoDate($row['date']),
                valueDate: null,
                bankRef: $this->synthesizeRef($row),
                narration: $this->buildNarration($row['desc'], $counterparty),
                isCredit: $isCredit,
                amount: $row['amount'],
                balance: $row['balance'],
                phone: $isCredit ? $this->donorPhone($counterparty) : null,
                // A TIPS row carries an institution label, not a payer name; the
                // person-name tail must never absorb that label.
                name: $this->extractName($row['desc'], $channel),
                channel: $channel,
                institution: $institution,
            );
        }

        // Running-balance check in reverse chronological order (oldest first).
        $previousBalance = null;
        foreach (array_reverse($lines) as $line) {
            if ($line->balance !== null && $previousBalance !== null) {
                $expected = round($previousBalance + ($line->isCredit ? $line->amount : -$line->amount), 2);
                if (abs($expected - $line->balance) > 0.01) {
                    $issues[] = "Row {$line->rowNo} ({$line->txnDate}): running balance {$line->balance} does not equal previous balance {$previousBalance} "
                        .($line->isCredit ? '+' : '-')." {$line->amount} (expected {$expected}).";
                }
            }
            $previousBalance = $line->balance ?? $previousBalance;
        }

        return [$lines, $issues];
    }

    /**
     * CREDIT when the money lands on one of Petra's own numbers from an outside
     * party. FROM == self (including the FROM == TO == self fee rows) is a
     * DEBIT.
     */
    protected function isCredit(?string $from, ?string $to): bool
    {
        return MpesaNumbers::isSelf($to) && ! MpesaNumbers::isSelf($from);
    }

    /**
     * The non-self party in FROM/TO. On a self->self fee row there is no outside
     * party, so return null.
     */
    protected function counterparty(?string $from, ?string $to): ?string
    {
        $fromSelf = MpesaNumbers::isSelf($from);
        $toSelf = MpesaNumbers::isSelf($to);

        if ($toSelf && ! $fromSelf) {
            return $from;
        }
        if ($fromSelf && ! $toSelf) {
            return $to;
        }

        return null;
    }

    /**
     * Donor phone for matching: ONLY a full Tanzanian MSISDN counterparty
     * (2557XXXXXXXX), normalised to its last 9 digits. Never a short PayBill
     * code, never a self number.
     */
    protected function donorPhone(?string $counterparty): ?string
    {
        if ($counterparty === null || MpesaNumbers::isSelf($counterparty)) {
            return null;
        }

        if (preg_match('/^255([67]\d{8})$/', $counterparty, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * The payer name rides in the DESCRIPTION tail after "from <num> - NAME" or
     * "to <num> - NAME"; wrapped fragments are already joined into $desc.
     *
     * A real payer PERSON-name only appears on M-Pesa-to-M-Pesa transfers. On
     * every other channel the tail after the dash is an institution / biller /
     * loan label ("TIPS- CRDB", "M-pesa Visa Card", "SONGESHA - FINCA LOAN"),
     * NOT a donor name — so name extraction is confined to the mpesa channel and
     * an institution can never be persisted as a donor name. TIPS institutions
     * are captured separately by extractInstitution(); a future TIPS variant that
     * embeds a real payer name can extend this once such a pattern is confirmed.
     */
    protected function extractName(array $desc, ?string $channel = null): ?string
    {
        if ($channel !== 'mpesa') {
            return null;
        }

        $text = trim(implode(' ', array_filter(array_map('trim', $desc))));
        if ($text === '') {
            return null;
        }

        if (preg_match('/\b(?:from|to)\s+\d{5,15}\s*-\s*(.+)$/i', $text, $m)) {
            $name = trim($m[1]);

            return $name === '' ? null : $name;
        }

        return null;
    }

    /**
     * Classify the row's source channel from its FROM/TO numbers and
     * description. Order matters: a self<->self fee/own row is internal; a TIPS
     * "FSP Disburse Fund" / "TIPS-" credit is tips; a full non-self MSISDN
     * counterparty is an M-Pesa person transfer; anything else with an outside
     * short code is a PayBill (bill/loan/agent) movement.
     *
     * @param  array<int, string>  $desc
     */
    protected function classifyChannel(?string $from, ?string $to, ?string $counterparty, array $desc): string
    {
        if (MpesaNumbers::isSelf($from) && MpesaNumbers::isSelf($to)) {
            return 'internal';
        }

        $text = trim(implode(' ', array_filter(array_map('trim', $desc))));

        if (stripos($text, 'FSP Disburse Fund') !== false || preg_match('/\bTIPS-/i', $text)) {
            return 'tips';
        }

        if ($counterparty !== null && preg_match('/^255[67]\d{8}$/', $counterparty)) {
            return 'mpesa';
        }

        return 'paybill';
    }

    /**
     * The sender institution on a TIPS row: the label after "TIPS-", trimmed
     * (the space after the dash is inconsistent in the source). Untrusted text,
     * displayed escaped. Returns null when no TIPS label is present.
     *
     * @param  array<int, string>  $desc
     */
    protected function extractInstitution(array $desc): ?string
    {
        $text = trim(implode(' ', array_filter(array_map('trim', $desc))));

        if (preg_match('/\bTIPS-\s*(.+)$/i', $text, $m)) {
            $institution = trim($m[1]);

            return $institution === '' ? null : $institution;
        }

        return null;
    }

    /**
     * Narration preserves the full joined description and appends the
     * counterparty number so it is searchable — safe untrusted text, escaped at
     * render time exactly like the CRDB narration.
     *
     * @param  array<int, string>  $desc
     */
    protected function buildNarration(array $desc, ?string $counterparty): string
    {
        $text = trim(implode(' ', array_filter(array_map('trim', $desc))));

        if ($counterparty !== null && ! str_contains($text, $counterparty)) {
            $text = trim($text.' '.$counterparty);
        }

        return $text;
    }

    /**
     * This export has no receipt/reference column, so the bank ref (also the
     * dedupe key input) is a deterministic hash of the row's stable fields.
     *
     * @param  array{date: string, from: ?string, to: ?string, amount: float, balance: ?float, desc: array<int, string>}  $row
     */
    protected function synthesizeRef(array $row): string
    {
        $key = implode('|', [
            $row['date'],
            $row['from'] ?? '',
            $row['to'] ?? '',
            number_format($row['amount'], 2, '.', ''),
            $row['balance'] !== null ? number_format($row['balance'], 2, '.', '') : '',
        ]);

        return 'MP-'.substr(sha1($key), 0, 16);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    protected function toIsoDate(string $mpesaDate): string
    {
        // "DD-MM-YYYY hh:mmAM/PM" -> "YYYY-MM-DD" (date only; time is not stored).
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})/', $mpesaDate, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        return $mpesaDate;
    }

    protected function toAmount(string $formatted): float
    {
        return (float) str_replace(',', '', $formatted);
    }
}
