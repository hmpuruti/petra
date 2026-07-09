<?php

namespace App\Enum;

/**
 * Fund accounting classes (spec 5H): where money may be spent.
 */
enum FundType: int
{
    use BaseEnum;

    case Unrestricted = 1;
    case Restricted = 2;
    case TemporarilyRestricted = 3;
    case InKind = 4;
    case Grant = 5;

    public function color(): string
    {
        return match ($this) {
            self::Unrestricted => 'emerald',
            self::Restricted => 'red',
            self::TemporarilyRestricted => 'amber',
            self::InKind => 'teal',
            self::Grant => 'indigo',
        };
    }

    public function isRestricted(): bool
    {
        return $this !== self::Unrestricted;
    }
}
