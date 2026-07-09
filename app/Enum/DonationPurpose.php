<?php

namespace App\Enum;

/**
 * What a gift is designated for. Mirrors Petra's campaign/project areas; the
 * canonical fund/campaign categories live in the campaigns module (Sprint 3).
 */
enum DonationPurpose: int
{
    use BaseEnum;

    case General = 1;
    case Construction = 2;
    case Accommodation = 3;
    case Health = 4;
    case Chapel = 5;
    case Recreation = 6;
    case FarmPoultryHandcraft = 7;
    case Equipment = 8;
    case FoodCare = 9;
    case StaffCaretaker = 10;
    case Other = 99;

    public function color(): string
    {
        return match ($this) {
            self::General => 'slate',
            self::Construction => 'amber',
            self::Accommodation => 'orange',
            self::Health => 'red',
            self::Chapel => 'violet',
            self::Recreation => 'teal',
            self::FarmPoultryHandcraft => 'emerald',
            self::Equipment => 'blue',
            self::FoodCare => 'pink',
            self::StaffCaretaker => 'cyan',
            self::Other => 'gray',
        };
    }
}
