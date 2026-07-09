<?php

namespace App\Enum;

enum GuestStatus: int
{
    use BaseEnum;

    case Invited = 1;
    case Confirmed = 2;
    case Declined = 3;

    public function color(): string
    {
        return match ($this) {
            self::Invited => 'gray',
            self::Confirmed => 'emerald',
            self::Declined => 'red',
        };
    }
}
