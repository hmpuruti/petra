<?php

namespace App\Enum;

enum DonorType: int
{
    use BaseEnum;

    case Individual = 1;
    case Company = 2;
    case Family = 3;
    case Church = 4;
    case Diaspora = 5;
    case Foundation = 6;
    case Group = 7;
    case Anonymous = 8;

    public function color(): string
    {
        return match ($this) {
            self::Individual => 'slate',
            self::Company => 'blue',
            self::Family => 'amber',
            self::Church => 'violet',
            self::Diaspora => 'cyan',
            self::Foundation => 'emerald',
            self::Group => 'teal',
            self::Anonymous => 'gray',
        };
    }

    public function isOrganisation(): bool
    {
        return in_array($this, [self::Company, self::Church, self::Foundation, self::Group], true);
    }
}
