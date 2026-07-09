<?php

namespace App\Enum;

enum LineDirection: int
{
    use BaseEnum;

    case Debit = 1;
    case Credit = 2;

    public function color(): string
    {
        return match ($this) {
            self::Debit => 'red',
            self::Credit => 'emerald',
        };
    }
}
