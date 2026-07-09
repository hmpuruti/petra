<?php

namespace App\Enum;

/**
 * Preferred communication language. English-only in the MVP; Swahili is wired
 * through i18n so it can be enabled without code changes.
 */
enum Language: int
{
    use BaseEnum;

    case English = 1;
    case Swahili = 2;

    public function locale(): string
    {
        return match ($this) {
            self::English => 'en',
            self::Swahili => 'sw',
        };
    }
}
