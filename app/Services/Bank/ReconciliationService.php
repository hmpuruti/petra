<?php

namespace App\Services\Bank;

use App\Enum\BankLineStatus;
use App\Enum\DonationChannel;
use App\Enum\DonationFormStatus;
use App\Enum\DonationStatus;
use App\Enum\MatchState;
use App\Enum\MatchType;
use App\Models\BankStatementLine;
use App\Models\Donation;
use App\Models\ReconciliationMatch;
use App\Models\User;
use App\Services\PledgeService;
use App\Services\ReferenceGenerator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Maker-checker application of reconciliation matches. Proposing marks intent
 * (maker, CAP_RECONCILE); approving applies effects (checker,
 * CAP_APPROVE_RECONCILIATION) — a different officer than the proposer.
 *
 * On approval the target resolves as:
 *  - donation: mark it Reconciled and stamp the bank reference
 *  - donation form: create the donation it was waiting for, mark form Matched
 *  - pledge: create a donation against the pledge and resync it
 */
class ReconciliationService
{
    public function __construct(
        protected ReferenceGenerator $references,
        protected PledgeService $pledges,
    ) {}

    /**
     * Maker: confirm a suggestion, or manually link a line to a target.
     *
     * @param  array{donation_id?: ?int, donation_form_id?: ?int, pledge_id?: ?int}  $target
     */
    public function propose(BankStatementLine $line, array $target, User $maker, ?ReconciliationMatch $suggestion = null, ?string $note = null): ReconciliationMatch
    {
        if (! $line->status->isOpen()) {
            throw new InvalidArgumentException(__('reconciliation.errors.line_closed'));
        }

        // A confirmed suggestion carries its own target; manual proposals must name one.
        if ($suggestion === null
            && empty($target['donation_id']) && empty($target['donation_form_id']) && empty($target['pledge_id'])) {
            throw new InvalidArgumentException(__('reconciliation.errors.no_target'));
        }

        return DB::transaction(function () use ($line, $target, $maker, $suggestion, $note) {
            if ($suggestion) {
                $suggestion->update([
                    'state' => MatchState::Proposed->value,
                    'proposed_by' => $maker->id,
                    'proposed_at' => now(),
                    'note' => $note,
                ]);
                $match = $suggestion;
            } else {
                // Manual proposals supersede any open suggestion on the line.
                $line->matches()
                    ->where('state', MatchState::Suggested->value)
                    ->update(['state' => MatchState::Rejected->value, 'rejected_at' => now(), 'rejected_by' => $maker->id]);

                $match = $line->matches()->create([
                    'donation_id' => $target['donation_id'] ?? null,
                    'donation_form_id' => $target['donation_form_id'] ?? null,
                    'pledge_id' => $target['pledge_id'] ?? null,
                    'match_type' => MatchType::Manual->value,
                    'confidence' => MatchType::Manual->baseConfidence(),
                    'reasons' => [__('reconciliation.manual_reason', ['name' => $maker->name])],
                    'state' => MatchState::Proposed->value,
                    'proposed_by' => $maker->id,
                    'proposed_at' => now(),
                    'note' => $note,
                ]);
            }

            $line->update(['status' => BankLineStatus::Proposed->value]);

            return $match;
        });
    }

    /**
     * Checker: approve a proposed match and apply its effects. The approver
     * must be a different officer than the proposer (super admin excepted).
     */
    public function approve(ReconciliationMatch $match, User $checker): ReconciliationMatch
    {
        if ($match->state !== MatchState::Proposed) {
            throw new InvalidArgumentException(__('reconciliation.errors.not_proposed'));
        }

        if ($match->proposed_by === $checker->id && ! $checker->isSuperAdmin()) {
            throw new InvalidArgumentException(__('reconciliation.errors.self_approve'));
        }

        return DB::transaction(function () use ($match, $checker) {
            $line = $match->line;
            $donation = $this->resolveDonation($match, $checker);

            $donation->update([
                'status' => DonationStatus::Reconciled->value,
                'external_txn_id' => $donation->external_txn_id ?: $line->bank_ref,
            ]);

            if ($donation->pledge_id) {
                $donation->pledge?->recalculate();
                if ($donation->pledge) {
                    $this->pledges->redistributeToSchedules($donation->pledge->fresh());
                }
            }
            if ($donation->campaign_id) {
                $donation->campaign?->recalculateTotals();
            }

            $match->update([
                'donation_id' => $donation->id,
                'state' => MatchState::Approved->value,
                'approved_by' => $checker->id,
                'approved_at' => now(),
            ]);

            $line->update([
                'status' => BankLineStatus::Matched->value,
                'matched_donation_id' => $donation->id,
            ]);

            activity()
                ->performedOn($match)
                ->causedBy($checker)
                ->withProperties([
                    'line' => $line->id,
                    'donation' => $donation->donation_code,
                    'bank_ref' => $line->bank_ref,
                ])
                ->log('reconciliation_approved');

            return $match->fresh();
        });
    }

    public function reject(ReconciliationMatch $match, User $checker, ?string $note = null): ReconciliationMatch
    {
        $match->update([
            'state' => MatchState::Rejected->value,
            'rejected_by' => $checker->id,
            'rejected_at' => now(),
            'note' => $note ?? $match->note,
        ]);

        $line = $match->line;
        if (! $line->matches()->whereIn('state', [MatchState::Suggested->value, MatchState::Proposed->value])->exists()) {
            $line->update(['status' => BankLineStatus::Unmatched->value]);
        }

        return $match;
    }

    public function ignore(BankStatementLine $line, User $user, ?string $note = null): BankStatementLine
    {
        $line->update(['status' => BankLineStatus::Ignored->value]);

        activity()->performedOn($line)->causedBy($user)
            ->withProperties(['note' => $note])->log('line_ignored');

        return $line;
    }

    /**
     * Anonymous/unknown deposit (spec workflow 4): keep it visible in the
     * queue history, posted to no donor — no receipt unless later identified.
     */
    public function markAnonymous(BankStatementLine $line, User $user, ?string $note = null): BankStatementLine
    {
        $line->update(['status' => BankLineStatus::Anonymous->value]);

        activity()->performedOn($line)->causedBy($user)
            ->withProperties(['note' => $note])->log('line_marked_anonymous');

        return $line;
    }

    /**
     * Turn the match target into a concrete donation.
     */
    protected function resolveDonation(ReconciliationMatch $match, User $checker): Donation
    {
        $line = $match->line;

        if ($match->donation_id) {
            return $match->donation;
        }

        if ($match->donation_form_id) {
            $form = $match->donationForm;

            $donation = Donation::create([
                'donation_code' => $this->references->donationCode(),
                'donor_id' => $form->donor_id,
                'donation_form_id' => $form->id,
                'amount' => $line->amount,
                'currency' => $line->import?->currency ?? 'TZS',
                'channel' => DonationChannel::CrdbBank->value,
                'reference' => $form->reference,
                'external_txn_id' => $line->bank_ref,
                'paid_at' => $line->txn_date,
                'recorded_at' => now(),
                'campaign_id' => $form->campaign_id,
                'fund_id' => $form->fund_id,
                'status' => DonationStatus::Posted->value,
                'created_by' => $match->proposed_by,
                'approved_by' => $checker->id,
                'approved_at' => now(),
            ]);

            $form->update(['status' => DonationFormStatus::Matched->value, 'donor_id' => $form->donor_id]);

            return $donation;
        }

        // Pledge target.
        $pledge = $match->pledge;

        return Donation::create([
            'donation_code' => $this->references->donationCode(),
            'donor_id' => $pledge->donor_id,
            'pledge_id' => $pledge->id,
            'amount' => $line->amount,
            'currency' => $line->import?->currency ?? 'TZS',
            'channel' => DonationChannel::CrdbBank->value,
            'external_txn_id' => $line->bank_ref,
            'paid_at' => $line->txn_date,
            'recorded_at' => now(),
            'campaign_id' => $pledge->campaign_id,
            'fund_id' => $pledge->fund_id,
            'status' => DonationStatus::Posted->value,
            'created_by' => $match->proposed_by,
            'approved_by' => $checker->id,
            'approved_at' => now(),
        ]);
    }
}
