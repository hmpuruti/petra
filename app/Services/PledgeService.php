<?php

namespace App\Services;

use App\Enum\DonorStatus;
use App\Enum\DonorType;
use App\Enum\PledgeScheduleStatus;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Pledge helpers: generating an installment schedule and keeping schedule rows
 * in step with what has actually been paid.
 */
class PledgeService
{
    public function __construct(
        protected ReferenceGenerator $references,
    ) {}

    /**
     * Resolve the donor for a pledge. Prefers an explicit donor_id; otherwise
     * takes the typed donor_name — reusing an exact-name match if one exists,
     * else creating a minimal Individual donor (name only, with a generated
     * donor code). Returns null when neither is supplied.
     *
     * @param  array<string, mixed>  $data
     */
    public function resolveDonorId(array $data, User $recorder): ?int
    {
        if (! empty($data['donor_id'])) {
            return (int) $data['donor_id'];
        }

        $name = trim((string) ($data['donor_name'] ?? ''));
        if ($name === '') {
            return null;
        }

        // Reuse an existing donor whose name matches after normalisation
        // (case/whitespace-insensitive). Stored names keep their original
        // casing; only the comparison is normalised.
        $normalized = \App\Support\DonorName::normalize($name);
        $existing = Donor::query()
            ->orderBy('id')
            ->get(['id', 'name'])
            ->first(fn (Donor $donor) => \App\Support\DonorName::normalize($donor->name) === $normalized);
        if ($existing) {
            return $existing->id;
        }

        return Donor::create([
            'donor_code' => $this->references->donorCode(),
            'type' => DonorType::Individual->value,
            'status' => DonorStatus::NewLead->value,
            'name' => $name,
            'created_by' => $recorder->id,
        ])->id;
    }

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
