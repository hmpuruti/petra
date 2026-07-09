<?php

namespace App\Enum;

enum BankImportStatus: int
{
    use BaseEnum;

    case Uploaded = 1;
    case Processing = 2;
    case Processed = 3;
    case NeedsReview = 4;
    case Failed = 5;

    public function color(): string
    {
        return match ($this) {
            self::Uploaded => 'gray',
            self::Processing => 'blue',
            self::Processed => 'emerald',
            self::NeedsReview => 'amber',
            self::Failed => 'red',
        };
    }
}
