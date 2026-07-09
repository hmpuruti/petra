<?php

namespace App\Enum;

/**
 * Lifecycle of a submitted digital donation form (the intake record that mints
 * the donor-facing PETRA reference before payment arrives).
 */
enum DonationFormStatus: int
{
    use BaseEnum;

    case Submitted = 1;
    case AwaitingPayment = 2;
    case Matched = 3;
    case Expired = 4;
    case Cancelled = 5;

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'blue',
            self::AwaitingPayment => 'amber',
            self::Matched => 'emerald',
            self::Expired => 'gray',
            self::Cancelled => 'red',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Submitted, self::AwaitingPayment], true);
    }
}
