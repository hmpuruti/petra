<?php

namespace App\Enum;

enum CampaignStatus: int
{
    use BaseEnum;

    case Draft = 1;
    case Active = 2;
    case Paused = 3;
    case Completed = 4;
    case Archived = 5;

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Active => 'emerald',
            self::Paused => 'amber',
            self::Completed => 'blue',
            self::Archived => 'slate',
        };
    }

    public function acceptsDonations(): bool
    {
        return $this === self::Active;
    }
}
