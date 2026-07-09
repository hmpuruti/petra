<?php

namespace App\Enum;

/**
 * Maker-checker lifecycle of a reconciliation match: the engine suggests,
 * a reconciler proposes (maker), a second officer approves (checker).
 */
enum MatchState: int
{
    use BaseEnum;

    case Suggested = 1;
    case Proposed = 2;
    case Approved = 3;
    case Rejected = 4;

    public function color(): string
    {
        return match ($this) {
            self::Suggested => 'blue',
            self::Proposed => 'amber',
            self::Approved => 'emerald',
            self::Rejected => 'red',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Suggested, self::Proposed], true);
    }
}
