<?php

namespace App\Enum;

enum DonorStatus: int
{
    use BaseEnum;

    case NewLead = 1;
    case Contacted = 2;
    case Pledged = 3;
    case Active = 4;
    case Recurring = 5;
    case Major = 6;
    case Dormant = 7;
    case Anonymous = 8;
    case DoNotContact = 9;

    public function color(): string
    {
        return match ($this) {
            self::NewLead => 'gray',
            self::Contacted => 'blue',
            self::Pledged => 'amber',
            self::Active => 'emerald',
            self::Recurring => 'teal',
            self::Major => 'violet',
            self::Dormant => 'orange',
            self::Anonymous => 'slate',
            self::DoNotContact => 'red',
        };
    }
}
