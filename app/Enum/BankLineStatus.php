<?php

namespace App\Enum;

/**
 * Reconciliation state of a single statement line.
 */
enum BankLineStatus: int
{
    use BaseEnum;

    case Unmatched = 1;
    case Suggested = 2;
    case Proposed = 3;
    case Matched = 4;
    case Ignored = 5;
    case Anonymous = 6;
    case Duplicate = 7;

    public function color(): string
    {
        return match ($this) {
            self::Unmatched => 'orange',
            self::Suggested => 'blue',
            self::Proposed => 'amber',
            self::Matched => 'emerald',
            self::Ignored => 'gray',
            self::Anonymous => 'slate',
            self::Duplicate => 'red',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Unmatched, self::Suggested, self::Proposed], true);
    }
}
