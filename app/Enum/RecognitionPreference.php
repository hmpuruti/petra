<?php

namespace App\Enum;

/**
 * How a donor wishes to be recognised publicly (donor wall, campaign pages).
 */
enum RecognitionPreference: int
{
    use BaseEnum;

    case ShowName = 1;
    case Anonymous = 2;
    case DoNotPublish = 3;

    public function color(): string
    {
        return match ($this) {
            self::ShowName => 'emerald',
            self::Anonymous => 'slate',
            self::DoNotPublish => 'red',
        };
    }
}
