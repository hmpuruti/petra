<?php

namespace App\Services\Payment;

use App\Enum\DonationChannel;

/**
 * Detects the Tanzanian mobile network operator from a phone number by its
 * two-digit prefix (ported from the events platform's PaymentChannelHelper),
 * and maps that carrier onto Petra's DonationChannel for the ledger.
 *
 * DigiCash collects from Vodacom / Tigo / Airtel / Halotel only. Vodacom
 * numbers settle as M-Pesa; the rest are grouped under OtherMobileMoney.
 */
class PhoneCarrier
{
    /** carrier key => two-digit prefixes (national last-9 form). */
    private const PREFIXES = [
        'mpesa' => ['74', '75', '76'],   // Vodacom
        'tigo' => ['65', '71', '67'],    // Tigo (Yas)
        'airtel' => ['68', '69', '78'],  // Airtel
        'halopesa' => ['61', '62'],      // Halotel
    ];

    /**
     * The DigiCash carrier key ('mpesa'|'tigo'|'airtel'|'halopesa') for a phone
     * number, or null when the prefix is not one DigiCash can collect from.
     */
    public static function detect(?string $phone): ?string
    {
        $prefix = substr(substr((string) $phone, -9), 0, 2);

        foreach (self::PREFIXES as $carrier => $prefixes) {
            if (in_array($prefix, $prefixes, true)) {
                return $carrier;
            }
        }

        return null;
    }

    /**
     * Map a carrier key onto the DonationChannel recorded in the ledger.
     */
    public static function toDonationChannel(?string $carrier): DonationChannel
    {
        return match ($carrier) {
            'mpesa' => DonationChannel::Mpesa,
            'tigo', 'airtel', 'halopesa' => DonationChannel::OtherMobileMoney,
            default => DonationChannel::OtherMobileMoney,
        };
    }

    /**
     * Whether a phone number belongs to a carrier DigiCash supports.
     */
    public static function isSupported(?string $phone): bool
    {
        return self::detect($phone) !== null;
    }
}
