<?php

namespace App\Services;

use App\Enum\DonationStatus;
use App\Models\Donation;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The donation ledger with maker-checker controls.
 *
 * Flow: whoever records a donation is the "maker". Manual donations at or above
 * the approval threshold land as Pending and need a different user (the
 * "checker" with CAP_APPROVE_DONATIONS) to post them. Below the threshold the
 * entry posts directly. Donations are never deleted — corrections are voids
 * with a reason, all captured in the activity log.
 */
class DonationService
{
    public function __construct(
        protected ReferenceGenerator $references,
        protected PledgeService $pledges,
    ) {}

    public function threshold(): float
    {
        return (float) config('petra.approval_threshold', 1_000_000);
    }

    public function requiresApproval(float $amount): bool
    {
        return $amount >= $this->threshold();
    }

    /**
     * Record a donation. Returns the created donation (Pending or Posted).
     *
     * @param  array<string, mixed>  $data
     */
    public function record(array $data, User $recorder): Donation
    {
        return DB::transaction(function () use ($data, $recorder) {
            $needsApproval = $this->requiresApproval((float) $data['amount']);

            // A campaign allocation inherits the campaign's fund and
            // restriction unless explicitly set.
            if (! empty($data['campaign_id'])) {
                $campaign = \App\Models\Campaign::find($data['campaign_id']);
                if ($campaign) {
                    $data['fund_id'] = $data['fund_id'] ?? $campaign->fund_id;
                    $data['is_restricted'] = $data['is_restricted'] ?? $campaign->is_restricted;
                }
            }

            $donation = Donation::create([
                ...$data,
                'donation_code' => $this->references->donationCode(),
                'recorded_at' => now(),
                'created_by' => $recorder->id,
                'status' => $needsApproval
                    ? DonationStatus::Pending->value
                    : DonationStatus::Posted->value,
            ]);

            if (! $needsApproval) {
                $this->syncAllocations($donation->fresh());
            }

            return $donation;
        });
    }

    /**
     * Checker approves a Pending donation, posting it to the ledger.
     */
    public function approve(Donation $donation, User $checker): Donation
    {
        if ($donation->status !== DonationStatus::Pending) {
            return $donation;
        }

        return DB::transaction(function () use ($donation, $checker) {
            $donation->update([
                'status' => DonationStatus::Posted->value,
                'approved_by' => $checker->id,
                'approved_at' => now(),
            ]);

            activity()
                ->performedOn($donation)
                ->causedBy($checker)
                ->log('donation_approved');

            $this->syncAllocations($donation->fresh());

            return $donation;
        });
    }

    /**
     * Void a donation (with reason + approver). Reverses its effect on any
     * linked pledge. Never deletes.
     */
    public function void(Donation $donation, User $approver, string $reason): Donation
    {
        if ($donation->status === DonationStatus::Voided) {
            return $donation;
        }

        return DB::transaction(function () use ($donation, $approver, $reason) {
            $donation->update([
                'status' => DonationStatus::Voided->value,
                'voided_by' => $approver->id,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            activity()
                ->performedOn($donation)
                ->causedBy($approver)
                ->withProperties(['reason' => $reason])
                ->log('donation_voided');

            $this->syncAllocations($donation->fresh());

            return $donation;
        });
    }

    /**
     * Refresh everything this donation is allocated to — pledge (+ schedule),
     * campaign rollups and project funding — after any ledger change.
     */
    protected function syncAllocations(Donation $donation): void
    {
        if ($donation->pledge_id && ($pledge = Pledge::find($donation->pledge_id))) {
            $pledge->recalculate();
            $this->pledges->redistributeToSchedules($pledge->fresh());
        }

        if ($donation->campaign_id) {
            \App\Models\Campaign::find($donation->campaign_id)?->recalculateTotals();
        }

        if ($donation->project_id) {
            \App\Models\Project::find($donation->project_id)?->recalculateFunded();
        }
    }
}
