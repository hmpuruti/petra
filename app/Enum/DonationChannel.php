<?php

namespace App\Enum;

/**
 * Payment channel a gift arrives through. Used by donation forms, pledges and
 * (from Sprint 4) reconciliation.
 */
enum DonationChannel: int
{
    use BaseEnum;

    case Mpesa = 1;
    case CrdbBank = 2;
    case Cash = 3;
    case Cheque = 4;
    case InKind = 5;
    case OtherMobileMoney = 6;
    case Diaspora = 7;
    case Corporate = 8;
    case Grant = 9;
    case Event = 10;
    case ChurchGroup = 11;
    case Card = 12;

    public function color(): string
    {
        return match ($this) {
            self::Mpesa => 'emerald',
            self::CrdbBank => 'blue',
            self::Cash => 'amber',
            self::Cheque => 'orange',
            self::InKind => 'teal',
            self::OtherMobileMoney => 'green',
            self::Diaspora => 'cyan',
            self::Corporate => 'violet',
            self::Grant => 'indigo',
            self::Event => 'pink',
            self::ChurchGroup => 'purple',
            self::Card => 'slate',
        };
    }
}
