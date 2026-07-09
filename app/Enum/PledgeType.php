<?php

namespace App\Enum;

enum PledgeType: int
{
    use BaseEnum;

    case OneTime = 1;
    case Installment = 2;
    case Monthly = 3;
    case Annual = 4;
    case Campaign = 5;
    case InKind = 6;
    case Corporate = 7;
    case Event = 8;
    case Anonymous = 9;

    public function color(): string
    {
        return match ($this) {
            self::OneTime => 'slate',
            self::Installment => 'blue',
            self::Monthly => 'emerald',
            self::Annual => 'teal',
            self::Campaign => 'violet',
            self::InKind => 'amber',
            self::Corporate => 'indigo',
            self::Event => 'pink',
            self::Anonymous => 'gray',
        };
    }

    /**
     * Types that are paid across a schedule of installments.
     */
    public function isScheduled(): bool
    {
        return in_array($this, [self::Installment, self::Monthly, self::Annual], true);
    }
}
