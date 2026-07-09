<?php

namespace App\Enum;

enum VolunteerStatus: int
{
    use BaseEnum;

    case Active = 1;
    case Inactive = 2;

    public function color(): string
    {
        return match ($this) {
            self::Active => 'emerald',
            self::Inactive => 'gray',
        };
    }
}
