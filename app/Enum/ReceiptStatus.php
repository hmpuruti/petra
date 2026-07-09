<?php

namespace App\Enum;

enum ReceiptStatus: int
{
    use BaseEnum;

    case Issued = 1;
    case Voided = 2;

    public function color(): string
    {
        return match ($this) {
            self::Issued => 'emerald',
            self::Voided => 'slate',
        };
    }
}
