<?php

namespace App\Services;

use App\Enum\PledgeScheduleStatus;
use App\Models\Pledge;
use Carbon\CarbonImmutable;

/**
 * Pledge helpers: generating an installment schedule and keeping schedule rows
 * in step with what has actually been paid.
 */
class PledgeService
{
    /**
     * Generate an evenly split installment schedule for a pledge. Any rounding
     * remainder is folded into the final installment so the rows sum to the
     * pledge amount exactly.
     */
    public function generateSchedule(Pledge $pledge, int $installments, string $frequency, string $firstDueDate): void
    {
        $pledge->schedules()->delete();

        $installments = max(1, $installments);
        $each = round((float) $pledge->amount / $installments, 2);
        $start = CarbonImmutable::parse($firstDueDate);

        $allocated = 0;
        for ($i = 1; $i <= $installments; $i++) {
            $amount = $i === $installments
                ? round((float) $pledge->amount - $allocated, 2)
                : $each;
            $allocated += $amount;

            $pledge->schedules()->create([
                'installment_no' => $i,
                'due_date' => $this->addInterval($start, $frequency, $i - 1)->toDateString(),
                'amount' => $amount,
                'amount_paid' => 0,
                'status' => PledgeScheduleStatus::Pending->value,
            ]);
        }
    }

    protected function addInterval(CarbonImmutable $start, string $frequency, int $steps): CarbonImmutable
    {
        return match ($frequency) {
            'weekly' => $start->addWeeks($steps),
            'quarterly' => $start->addMonths($steps * 3),
            'annually' => $start->addYears($steps),
            default => $start->addMonths($steps), // monthly
        };
    }

    /**
     * Redistribute the pledge's total paid amount across its schedule rows,
     * earliest first. Idempotent — safe to call after any donation is posted,
     * approved or voided (it resets and re-applies from the current total).
     */
    public function redistributeToSchedules(Pledge $pledge): void
    {
        $schedules = $pledge->schedules()->get();
        if ($schedules->isEmpty()) {
            return;
        }

        $remaining = (float) $pledge->amount_paid;

        foreach ($schedules as $row) {
            $applied = min($remaining, (float) $row->amount);
            $applied = max(0, $applied);
            $row->amount_paid = round($applied, 2);
            $remaining = max(0, $remaining - $applied);
            $this->refreshScheduleStatus($row);
            $row->save();
        }
    }

    public function refreshScheduleStatus($row): void
    {
        if ((float) $row->amount_paid >= (float) $row->amount) {
            $row->status = PledgeScheduleStatus::Paid;
        } elseif ((float) $row->amount_paid > 0) {
            $row->status = $row->isOverdue() ? PledgeScheduleStatus::Overdue : PledgeScheduleStatus::PartiallyPaid;
        } else {
            $row->status = $row->isOverdue() ? PledgeScheduleStatus::Overdue : PledgeScheduleStatus::Pending;
        }
    }
}
