<?php

namespace App\Enum;

enum ContactType: int
{
    use BaseEnum;

    case Phone = 1;
    case Email = 2;
    case Address = 3;
    case Whatsapp = 4;

    public function icon(): string
    {
        return match ($this) {
            self::Phone => 'phone',
            self::Email => 'envelope',
            self::Address => 'map-pin',
            self::Whatsapp => 'chat',
        };
    }
}
