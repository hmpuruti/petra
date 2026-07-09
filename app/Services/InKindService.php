<?php

namespace App\Services;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\InKindStatus;
use App\Models\Donation;
use App\Models\InKindDonation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * In-kind gift lifecycle (spec workflow 5): pledge -> receive -> value
 * approval -> ledger. Values need a second officer (spec 11): the recorder
 * cannot approve their own valuation. Approval posts an InKind-channel
 * donation so totals, campaigns and receipts treat it like money.
 */
class InKindService
{
    public function __construct(
        protected ReferenceGenerator $references,
        protected DonationService $donations,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(array $data, User $recorder): InKindDonation
    {
        return InKindDonation::create([
            ...$data,
            'code' => $this->references->inKindCode(),
            'currency' => $data['currency'] ?? config('petra.default_currency'),
            'status' => empty($data['date_received'])
                ? InKindStatus::Pledged->value
                : InKindStatus::Received->value,
            'created_by' => $recorder->id,
        ]);
    }

    /**
     * Goods arrived: capture date, condition and storage.
     */
    public function receive(InKindDonation $gift, User $user, array $data): InKindDonation
    {
        if ($gift->status !== InKindStatus::Pledged) {
            throw new InvalidArgumentException(__('inkind.errors.not_pledged'));
        }

        $gift->update([
            'date_received' => $data['date_received'] ?? now()->toDateString(),
            'condition' => $data['condition'] ?? $gift->condition?->value,
            'storage_location' => $data['storage_location'] ?? $gift->storage_location,
            'quantity' => $data['quantity'] ?? $gift->quantity,
            'status' => InKindStatus::Received->value,
        ]);

        activity()->performedOn($gift)->causedBy($user)->log('inkind_received');

        return $gift;
    }

    /**
     * Second officer approves the valuation -> posts to the donation ledger.
     */
    public function approveValue(InKindDonation $gift, User $approver): InKindDonation
    {
        if ($gift->status !== InKindStatus::Received) {
            throw new InvalidArgumentException(__('inkind.errors.not_received'));
        }

        if ($gift->created_by === $approver->id && ! $approver->isSuperAdmin()) {
            throw new InvalidArgumentException(__('inkind.errors.self_approve'));
        }

        if ((float) $gift->estimated_value <= 0) {
            throw new InvalidArgumentException(__('inkind.errors.no_value'));
        }

        return DB::transaction(function () use ($gift, $approver) {
            $donation = Donation::create([
                'donation_code' => $this->references->donationCode(),
                'donor_id' => $gift->donor_id,
                'amount' => $gift->estimated_value,
                'currency' => $gift->currency,
                'channel' => DonationChannel::InKind->value,
                'reference' => $gift->code,
                'paid_at' => $gift->date_received?->toDateString(),
                'recorded_at' => now(),
                'campaign_id' => $gift->campaign_id,
                'fund_id' => $gift->fund_id,
                'project_id' => $gift->project_id,
                'status' => DonationStatus::Posted->value,
                'created_by' => $gift->created_by,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $gift->update([
                'status' => InKindStatus::Valued->value,
                'value_approved_by' => $approver->id,
                'value_approved_at' => now(),
                'donation_id' => $donation->id,
            ]);

            $donation->campaign?->recalculateTotals();
            $donation->project?->recalculateFunded();

            activity()->performedOn($gift)->causedBy($approver)
                ->withProperties(['donation' => $donation->donation_code, 'value' => (string) $gift->estimated_value])
                ->log('inkind_value_approved');

            return $gift->fresh();
        });
    }

    /**
     * Disposal tracking (consumed, distributed, written off…).
     */
    public function dispose(InKindDonation $gift, User $user, string $note): InKindDonation
    {
        if ($gift->status !== InKindStatus::Valued) {
            throw new InvalidArgumentException(__('inkind.errors.not_valued'));
        }

        $gift->update([
            'status' => InKindStatus::Disposed->value,
            'disposed_at' => now(),
            'disposal_note' => $note,
            'disposed_by' => $user->id,
        ]);

        activity()->performedOn($gift)->causedBy($user)
            ->withProperties(['note' => $note])->log('inkind_disposed');

        return $gift;
    }
}
