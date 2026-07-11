<?php

namespace App\Enum;

/**
 * How a statement line was matched (spec 5F rule order). The value doubles as
 * the rule priority — lower value = stronger rule.
 */
enum MatchType: int
{
    use BaseEnum;

    case PetraReference = 1;
    case BankReference = 2;
    case PhoneInNarration = 3;
    case NameAmountDate = 4;
    case Fuzzy = 5;
    case Manual = 6;
    case AmountDate = 7;

    public function color(): string
    {
        return match ($this) {
            self::PetraReference => 'emerald',
            self::BankReference => 'teal',
            self::PhoneInNarration => 'blue',
            self::NameAmountDate => 'amber',
            self::Fuzzy => 'orange',
            self::Manual => 'violet',
            self::AmountDate => 'slate',
        };
    }

    public function baseConfidence(): int
    {
        return match ($this) {
            self::PetraReference => 95,
            self::BankReference => 90,
            self::PhoneInNarration => 75,
            self::NameAmountDate => 65,
            self::Fuzzy => 55,
            self::Manual => 100,
            // Weakest last-resort rule: amount + date only, on a phone-less
            // line. The sender must be human-verified before approval.
            self::AmountDate => 50,
        };
    }
}
