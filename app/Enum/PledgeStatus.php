<?php

namespace App\Enum;

enum PledgeStatus: int
{
    use BaseEnum;

    case Draft = 1;
    case Confirmed = 2;
    case ReminderScheduled = 3;
    case PartiallyPaid = 4;
    case FullyPaid = 5;
    case Overdue = 6;
    case Cancelled = 7;
    case WrittenOff = 8;
    case Converted = 9;

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Confirmed => 'blue',
            self::ReminderScheduled => 'cyan',
            self::PartiallyPaid => 'amber',
            self::FullyPaid => 'emerald',
            self::Overdue => 'red',
            self::Cancelled => 'slate',
            self::WrittenOff => 'orange',
            self::Converted => 'violet',
        };
    }

    /**
     * Statuses that still expect money to come in.
     */
    public function isOutstanding(): bool
    {
        return in_array($this, [
            self::Confirmed,
            self::ReminderScheduled,
            self::PartiallyPaid,
            self::Overdue,
        ], true);
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::FullyPaid, self::Cancelled, self::WrittenOff, self::Converted], true);
    }
}
