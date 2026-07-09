<?php

namespace App\Services;

use App\Enum\DonationChannel;
use App\Enum\GrantMilestoneType;
use App\Enum\GrantStatus;
use App\Models\Grant;
use App\Models\GrantMilestone;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Grant pipeline (spec 5K). Status moves follow the enum's transition map;
 * completing a Disbursement milestone records the money through the standard
 * DonationService — so the maker-checker threshold and campaign/fund rollups
 * apply to grant income exactly like any other gift.
 */
class GrantService
{
    public function __construct(
        protected ReferenceGenerator $references,
        protected DonationService $donations,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(array $data, User $recorder): Grant
    {
        $n = $this->references->nextNumber('PETRA-GR', null);

        return Grant::create([
            ...$data,
            'code' => sprintf('PETRA-GR-%06d', $n),
            'currency' => $data['currency'] ?? config('petra.default_currency'),
            'created_by' => $recorder->id,
        ]);
    }

    public function updateStatus(Grant $grant, GrantStatus $next, User $user): Grant
    {
        if (! $grant->status->canTransitionTo($next)) {
            throw new InvalidArgumentException(__('grants.errors.bad_transition', [
                'from' => $grant->status->label(),
                'to' => $next->label(),
            ]));
        }

        $grant->update(['status' => $next->value]);

        activity()->performedOn($grant)->causedBy($user)
            ->withProperties(['to' => $next->name])->log('grant_status_changed');

        return $grant;
    }

    /**
     * Complete a milestone. Disbursements must carry an amount and are posted
     * to the ledger as Grant-channel income.
     */
    public function completeMilestone(GrantMilestone $milestone, User $user): GrantMilestone
    {
        if ($milestone->completed_at) {
            return $milestone;
        }

        return DB::transaction(function () use ($milestone, $user) {
            $donationId = null;

            if ($milestone->type === GrantMilestoneType::Disbursement) {
                if ((float) $milestone->amount <= 0) {
                    throw new InvalidArgumentException(__('grants.errors.no_amount'));
                }

                $grant = $milestone->grant;
                $donation = $this->donations->record([
                    'donor_id' => $grant->donor_id,
                    'amount' => $milestone->amount,
                    'currency' => $grant->currency,
                    'channel' => DonationChannel::Grant->value,
                    'reference' => $grant->code,
                    'paid_at' => now()->toDateString(),
                    'campaign_id' => $grant->campaign_id,
                    'fund_id' => $grant->fund_id,
                    'is_restricted' => true,
                ], $user);

                $donationId = $donation->id;
            }

            $milestone->update([
                'completed_at' => now(),
                'completed_by' => $user->id,
                'donation_id' => $donationId,
            ]);

            activity()->performedOn($milestone->grant)->causedBy($user)
                ->withProperties(['milestone' => $milestone->title, 'type' => $milestone->type->name])
                ->log('grant_milestone_completed');

            return $milestone->fresh();
        });
    }
}
