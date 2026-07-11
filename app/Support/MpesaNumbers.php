<?php

namespace App\Support;

/**
 * Petra's own M-Pesa numbers, read from config('petra.mpesa'). A counterparty
 * equal to one of these is Petra itself on its own statement — never a donor —
 * so the statement parser and the reconciliation matchers all consult this one
 * accessor to exclude them. Numbers are compared digits-only so a stored
 * number with spaces or a country-code prefix still matches its raw form.
 */
class MpesaNumbers
{
    /**
     * Configured self numbers, digits-only and de-duplicated.
     *
     * @return array<int, string>
     */
    public static function selfNumbers(): array
    {
        $numbers = array_map(
            fn ($n) => preg_replace('/\D+/', '', (string) $n),
            array_values((array) config('petra.mpesa', [])),
        );

        return array_values(array_unique(array_filter($numbers, fn ($n) => $n !== '')));
    }

    /**
     * Is the given number one of Petra's own M-Pesa numbers? Compares on the
     * last 9 digits so account-code and country-code variants still match.
     */
    public static function isSelf(?string $number): bool
    {
        $digits = preg_replace('/\D+/', '', (string) $number);
        if ($digits === '') {
            return false;
        }

        foreach (self::selfNumbers() as $self) {
            if ($self === $digits) {
                return true;
            }
            if (strlen($digits) >= 9 && strlen($self) >= 9
                && substr($self, -9) === substr($digits, -9)) {
                return true;
            }
        }

        return false;
    }
}
