<?php

namespace App\Enum;

/**
 * In-kind gift lifecycle (spec 5J / workflow 5): promised -> received ->
 * value approved (posts to the ledger) -> optionally disposed. Receipting
 * happens on the posted ledger donation like any other gift.
 */
enum InKindStatus: int
{
    use BaseEnum;

    case Pledged = 1;
    case Received = 2;
    case Valued = 3;
    case Disposed = 4;

    public function color(): string
    {
        return match ($this) {
            self::Pledged => 'amber',
            self::Received => 'blue',
            self::Valued => 'emerald',
            self::Disposed => 'slate',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pledged => $next === self::Received,
            self::Received => $next === self::Valued,
            self::Valued => $next === self::Disposed,
            self::Disposed => false,
        };
    }
}
