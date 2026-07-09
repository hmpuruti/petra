<?php

namespace App\Enum;

/**
 * Construction/project delivery stages (spec 5I). Ordered — the value doubles
 * as the position in the milestone progression.
 */
enum ProjectMilestone: int
{
    use BaseEnum;

    case Planning = 1;
    case Foundation = 2;
    case Structure = 3;
    case Roofing = 4;
    case Finishing = 5;
    case Equipment = 6;
    case Inspection = 7;
    case Launch = 8;
    case Completed = 9;

    public function color(): string
    {
        return match ($this) {
            self::Planning => 'gray',
            self::Foundation => 'amber',
            self::Structure => 'orange',
            self::Roofing => 'blue',
            self::Finishing => 'cyan',
            self::Equipment => 'violet',
            self::Inspection => 'indigo',
            self::Launch => 'teal',
            self::Completed => 'emerald',
        };
    }

    /**
     * Progress through the milestones as a 0–100 percentage.
     */
    public function progressPercent(): int
    {
        $max = count(self::cases());

        return (int) round(($this->value / $max) * 100);
    }
}
