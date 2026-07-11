<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Generates the unique, sequential, gap-free references used across Petra.
 *
 *   Donation form / payment ref : PETRA-2026-000123   (the reference a donor
 *                                 quotes when paying — critical for bank matching)
 *   Donor code                  : PETRA-D-000123
 *   Pledge ref                  : PETRA-PL-000123
 *   Receipt number              : PETRA/RCPT/2026/000123
 *
 * Numbers are allocated atomically under a row lock so concurrent requests
 * (e.g. two M-Pesa callbacks) never collide or skip. Formats are overridable
 * so the receipt scheme can be configured to the accountant's preference.
 */
class ReferenceGenerator
{
    public function __construct(
        protected string $prefix = 'PETRA',
        protected int $pad = 6,
    ) {
        $this->prefix = (string) config('petra.reference_prefix', $this->prefix);
    }

    /**
     * The donor-facing payment reference: PETRA-{year}-{NNNNNN}.
     */
    public function donationReference(?int $year = null): string
    {
        $year ??= (int) now()->year;
        $n = $this->nextNumber($this->prefix, $year);

        return sprintf('%s-%d-%0'.$this->pad.'d', $this->prefix, $year, $n);
    }

    /**
     * Auto-generated payment reference for a recorded donation when the officer
     * did not capture a donor-quoted one: PETRA-PAY-{year}-{NNNNNN} (year-scoped,
     * on its own sequence so it never collides with the donation-form scheme).
     */
    public function paymentReference(?int $year = null): string
    {
        $year ??= (int) now()->year;
        $n = $this->nextNumber($this->prefix.'-PAY', $year);

        return sprintf('%s-PAY-%d-%0'.$this->pad.'d', $this->prefix, $year, $n);
    }

    /**
     * Donor code: PETRA-D-{NNNNNN} (not year-scoped).
     */
    public function donorCode(): string
    {
        $n = $this->nextNumber($this->prefix.'-D', null);

        return sprintf('%s-D-%0'.$this->pad.'d', $this->prefix, $n);
    }

    /**
     * Pledge reference: PETRA-PL-{NNNNNN} (not year-scoped).
     */
    public function pledgeReference(): string
    {
        $n = $this->nextNumber($this->prefix.'-PL', null);

        return sprintf('%s-PL-%0'.$this->pad.'d', $this->prefix, $n);
    }

    /**
     * Ledger donation code: PETRA-DN-{NNNNNN} (not year-scoped).
     */
    public function donationCode(): string
    {
        $n = $this->nextNumber($this->prefix.'-DN', null);

        return sprintf('%s-DN-%0'.$this->pad.'d', $this->prefix, $n);
    }

    /**
     * In-kind gift code: PETRA-IK-{NNNNNN} (not year-scoped).
     */
    public function inKindCode(): string
    {
        $n = $this->nextNumber($this->prefix.'-IK', null);

        return sprintf('%s-IK-%0'.$this->pad.'d', $this->prefix, $n);
    }

    /**
     * Receipt number: PETRA/RCPT/{year}/{NNNNNN} (sequential, auditable).
     */
    public function receiptNumber(?int $year = null): string
    {
        $year ??= (int) now()->year;
        $n = $this->nextNumber('RCPT', $year);

        return sprintf('%s/RCPT/%d/%0'.$this->pad.'d', $this->prefix, $year, $n);
    }

    /**
     * Atomically allocate and return the next integer for a (prefix, year) key.
     * Unscoped schemes pass null; they are stored under the sentinel year 0 so
     * the unique (prefix, year) index can enforce a single row (a NULL year is
     * distinct under MariaDB's unique index and admits a duplicate-row race).
     */
    public function nextNumber(string $prefix, ?int $year): int
    {
        $year ??= 0;

        return DB::transaction(function () use ($prefix, $year) {
            $row = DB::table('reference_sequences')
                ->where('prefix', $prefix)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                DB::table('reference_sequences')->insert([
                    'prefix' => $prefix,
                    'year' => $year,
                    'next_number' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return 1;
            }

            $next = (int) $row->next_number + 1;

            DB::table('reference_sequences')
                ->where('id', $row->id)
                ->update(['next_number' => $next, 'updated_at' => now()]);

            return $next;
        });
    }
}
