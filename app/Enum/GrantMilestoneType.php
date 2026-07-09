<?php

namespace App\Enum;

/**
 * Grant obligations tracked on the shared milestone timeline: proposal
 * deadlines, narrative/financial reports, disbursements and compliance items.
 */
enum GrantMilestoneType: int
{
    use BaseEnum;

    case Proposal = 1;
    case NarrativeReport = 2;
    case FinancialReport = 3;
    case Disbursement = 4;
    case Compliance = 5;
    case Other = 6;

    public function color(): string
    {
        return match ($this) {
            self::Proposal => 'blue',
            self::NarrativeReport => 'violet',
            self::FinancialReport => 'indigo',
            self::Disbursement => 'emerald',
            self::Compliance => 'amber',
            self::Other => 'gray',
        };
    }
}
