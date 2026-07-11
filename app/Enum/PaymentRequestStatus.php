<?php

namespace App\Enum;

/**
 * Lifecycle of a mobile-money payment request (an STK push) before it becomes
 * a Donation. The gateway is the sole oracle: a request only moves to Success
 * or Failed once DigiCash has been re-queried, never on the strength of a
 * callback payload.
 */
enum PaymentRequestStatus: int
{
    use BaseEnum;

    case Pending = 1;
    case Success = 2;
    case Failed = 3;

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Success => 'emerald',
            self::Failed => 'red',
        };
    }

    /**
     * A terminal state never transitions again — settlement is idempotent.
     */
    public function isTerminal(): bool
    {
        return $this === self::Success || $this === self::Failed;
    }
}
