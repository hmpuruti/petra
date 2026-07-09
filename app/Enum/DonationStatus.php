<?php

namespace App\Enum;

/**
 * Lifecycle of a recorded donation in the ledger.
 *
 * MVP maker-checker flow uses: Pending -> Posted (approved) or Voided.
 * The reconciliation states (Reconciled / PartiallyMatched / Unmatched /
 * DuplicateSuspected) come into play from Sprint 4.
 */
enum DonationStatus: int
{
    use BaseEnum;

    case Pending = 1;
    case Posted = 2;
    case Reconciled = 3;
    case PartiallyMatched = 4;
    case Unmatched = 5;
    case DuplicateSuspected = 6;
    case Refunded = 7;
    case Voided = 8;
    case Receipted = 9;

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Posted => 'blue',
            self::Reconciled => 'emerald',
            self::PartiallyMatched => 'cyan',
            self::Unmatched => 'orange',
            self::DuplicateSuspected => 'red',
            self::Refunded => 'violet',
            self::Voided => 'slate',
            self::Receipted => 'teal',
        };
    }

    /**
     * Does this donation count towards received totals?
     */
    public function isEffective(): bool
    {
        return in_array($this, [
            self::Posted,
            self::Reconciled,
            self::PartiallyMatched,
            self::Receipted,
        ], true);
    }

    public function isVoided(): bool
    {
        return $this === self::Voided;
    }

    /**
     * Integer values of the statuses that count towards received totals.
     *
     * @return array<int, int>
     */
    public static function effectiveValues(): array
    {
        return array_values(array_map(
            fn (self $s) => $s->value,
            array_filter(self::cases(), fn (self $s) => $s->isEffective()),
        ));
    }
}
