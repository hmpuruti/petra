<?php

namespace App\Enum;

enum ItemCondition: int
{
    use BaseEnum;

    case New = 1;
    case Good = 2;
    case Fair = 3;
    case Poor = 4;

    public function color(): string
    {
        return match ($this) {
            self::New => 'emerald',
            self::Good => 'teal',
            self::Fair => 'amber',
            self::Poor => 'red',
        };
    }
}
