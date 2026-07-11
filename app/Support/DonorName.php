<?php

namespace App\Support;

/**
 * Shared normalisation for donor matching. These helpers are for *comparison
 * only* — stored donor names and phones keep their original formatting. The
 * name rule mirrors the loose equality staff expect ("  Amina  Hassan " and
 * "amina hassan" are the same person); the phone rule matches the payment-side
 * donor lookup (last 9 significant digits).
 */
class DonorName
{
    /**
     * Normalise a name for equality comparison: trim, collapse internal
     * whitespace to single spaces, and lower-case (multibyte-aware).
     */
    public static function normalize(?string $name): string
    {
        $name = trim((string) $name);
        $name = preg_replace('/\s+/u', ' ', $name);

        return mb_strtolower($name);
    }

    /**
     * Normalise a phone number to its last 9 significant digits (digits only),
     * so a stored '+255 744 123 456' compares equal to '0744123456'. Returns
     * null when there are fewer than 9 digits to compare on.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        return substr($digits, -9);
    }
}
