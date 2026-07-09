<?php

namespace App\Enum;

enum EventStatus: int
{
    use BaseEnum;

    case Draft = 1;
    case Published = 2;
    case Completed = 3;
    case Cancelled = 4;

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Published => 'emerald',
            self::Completed => 'blue',
            self::Cancelled => 'red',
        };
    }
}
