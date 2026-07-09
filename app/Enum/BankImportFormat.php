<?php

namespace App\Enum;

enum BankImportFormat: int
{
    use BaseEnum;

    case Pdf = 1;
    case Csv = 2;
    case Excel = 3;

    public function color(): string
    {
        return match ($this) {
            self::Pdf => 'red',
            self::Csv => 'emerald',
            self::Excel => 'green',
        };
    }
}
