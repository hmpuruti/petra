<?php

namespace App\Enum;

enum PledgeScheduleStatus: int
{
    use BaseEnum;

    case Pending = 1;
    case Due = 2;
    case PartiallyPaid = 3;
    case Paid = 4;
    case Overdue = 5;
    case Skipped = 6;

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Due => 'blue',
            self::PartiallyPaid => 'amber',
            self::Paid => 'emerald',
            self::Overdue => 'red',
            self::Skipped => 'slate',
        };
    }

    public function isSettled(): bool
    {
        return in_array($this, [self::Paid, self::Skipped], true);
    }
}
