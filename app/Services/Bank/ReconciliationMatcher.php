<?php

namespace App\Services\Bank;

use App\Enum\BankLineStatus;
use App\Enum\DonationFormStatus;
use App\Enum\DonationStatus;
use App\Enum\MatchState;
use App\Enum\MatchType;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Models\Donation;
use App\Models\DonationForm;
use App\Models\Donor;
use App\Models\Pledge;
use App\Support\MpesaNumbers;

/**
 * Suggestion engine (spec 5F rule order). For each open CREDIT line it
 * records the strongest match found with a confidence score and the evidence
 * behind it. Suggestions never apply themselves — a reconciler proposes and a
 * second officer approves (maker-checker).
 */
class ReconciliationMatcher
{
    protected const NAME_SIMILARITY_STRONG = 90;

    protected const NAME_SIMILARITY_OK = 82;

    protected const DATE_WINDOW_DAYS = 30;

    public function suggestFor(BankStatementImport $import): int
    {
        $suggested = 0;

        $lines = $import->lines()
            ->credits()
            ->where('status', BankLineStatus::Unmatched->value)
            ->get();

        foreach ($lines as $line) {
            if ($this->suggestForLine($line)) {
                $suggested++;
            }
        }

        return $suggested;
    }

    public function suggestForLine(BankStatementLine $line): bool
    {
        $suggestion = $this->byPetraReference($line)
            ?? $this->byBankReference($line)
            ?? $this->byPhone($line)
            ?? $this->byNameAmountDate($line)
            ?? $this->byFuzzyName($line)
            ?? $this->byAmountDate($line);

        if ($suggestion === null) {
            return false;
        }

        $line->matches()->create([
            ...$suggestion,
            'state' => MatchState::Suggested->value,
        ]);

        $line->update(['status' => BankLineStatus::Suggested->value]);

        return true;
    }

    // ── Rules, strongest first ──────────────────────────────────────────────

    /**
     * @return array<string, mixed>|null
     */
    protected function byPetraReference(BankStatementLine $line): ?array
    {
        if (! $line->extracted_reference) {
            return null;
        }

        $form = DonationForm::where('reference', $line->extracted_reference)
            ->whereIn('status', [DonationFormStatus::Submitted->value, DonationFormStatus::AwaitingPayment->value])
            ->first();

        if ($form) {
            $confidence = MatchType::PetraReference->baseConfidence();
            $reasons = ["Narration quotes {$line->extracted_reference}, matching this donation form."];

            if (abs((float) $form->amount - (float) $line->amount) < 0.01) {
                $confidence = min(99, $confidence + 3);
                $reasons[] = 'Amount matches the form exactly.';
            } else {
                $reasons[] = sprintf('Amount differs (form %s vs line %s).', $form->amount, $line->amount);
            }

            return [
                'donation_form_id' => $form->id,
                'match_type' => MatchType::PetraReference->value,
                'confidence' => $confidence,
                'reasons' => $reasons,
            ];
        }

        $donation = Donation::where('reference', $line->extracted_reference)
            ->whereIn('status', [DonationStatus::Pending->value, DonationStatus::Posted->value, DonationStatus::Unmatched->value])
            ->whereNull('receipt_id')
            ->first();

        if ($donation) {
            return [
                'donation_id' => $donation->id,
                'match_type' => MatchType::PetraReference->value,
                'confidence' => MatchType::PetraReference->baseConfidence(),
                'reasons' => ["Narration quotes {$line->extracted_reference}, matching donation {$donation->donation_code}."],
            ];
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function byBankReference(BankStatementLine $line): ?array
    {
        if (! $line->bank_ref) {
            return null;
        }

        $donation = Donation::where('external_txn_id', $line->bank_ref)
            ->whereNotIn('status', [DonationStatus::Voided->value])
            ->first();

        if (! $donation) {
            return null;
        }

        return [
            'donation_id' => $donation->id,
            'match_type' => MatchType::BankReference->value,
            'confidence' => MatchType::BankReference->baseConfidence(),
            'reasons' => ["Bank reference {$line->bank_ref} equals the transaction id on donation {$donation->donation_code}."],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function byPhone(BankStatementLine $line): ?array
    {
        if (! $line->extracted_phone || MpesaNumbers::isSelf($line->extracted_phone)) {
            return null;
        }

        $donor = Donor::query()
            ->get()
            ->first(fn (Donor $d) => $d->primary_phone
                && str_ends_with(preg_replace('/\D+/', '', $d->primary_phone), $line->extracted_phone));

        if (! $donor) {
            return null;
        }

        $reasons = ["Phone …{$line->extracted_phone} in the narration belongs to donor {$donor->name} ({$donor->donor_code})."];

        // Prefer an outstanding pledge of this donor; exact amounts boost.
        $pledge = Pledge::outstanding()
            ->where('donor_id', $donor->id)
            ->orderByRaw('ABS(balance - ?) ASC', [(float) $line->amount])
            ->first();

        $confidence = MatchType::PhoneInNarration->baseConfidence();

        if ($pledge) {
            if (abs((float) $pledge->balance - (float) $line->amount) < 0.01) {
                $confidence = min(90, $confidence + 10);
                $reasons[] = "Amount equals the outstanding balance on pledge {$pledge->pledge_ref}.";
            } else {
                $reasons[] = "Donor has outstanding pledge {$pledge->pledge_ref} (balance {$pledge->balance}).";
            }

            return [
                'pledge_id' => $pledge->id,
                'match_type' => MatchType::PhoneInNarration->value,
                'confidence' => $confidence,
                'reasons' => $reasons,
            ];
        }

        $form = DonationForm::where('donor_id', $donor->id)
            ->whereIn('status', [DonationFormStatus::Submitted->value, DonationFormStatus::AwaitingPayment->value])
            ->first();

        if ($form) {
            $reasons[] = "Donor has open donation form {$form->reference}.";

            return [
                'donation_form_id' => $form->id,
                'match_type' => MatchType::PhoneInNarration->value,
                'confidence' => $confidence,
                'reasons' => $reasons,
            ];
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function byNameAmountDate(BankStatementLine $line): ?array
    {
        return $this->nameBasedRule($line, requireAmountAndDate: true);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function byFuzzyName(BankStatementLine $line): ?array
    {
        return $this->nameBasedRule($line, requireAmountAndDate: false);
    }

    /**
     * Weakest, last-resort rule for phone-less lines (chiefly TIPS donations
     * that carry no sender phone and no payer name): fall back to amount + date
     * alone. Candidates are outstanding pledges whose balance or amount equals
     * the line amount with an expected_date inside the 30-day window, plus open
     * donation forms of the same amount. Fires ONLY when exactly one candidate
     * exists across both sets — any ambiguity yields no suggestion. The reasons
     * spell out that the sender is unconfirmed and must be verified before an
     * officer approves.
     *
     * @return array<string, mixed>|null
     */
    protected function byAmountDate(BankStatementLine $line): ?array
    {
        $amount = (float) $line->amount;

        $pledges = Pledge::outstanding()->with('donor:id,name,donor_code')->get()
            ->filter(function (Pledge $pledge) use ($line, $amount) {
                $amountOk = abs((float) $pledge->balance - $amount) < 0.01
                    || abs((float) $pledge->amount - $amount) < 0.01;
                $dateOk = $pledge->expected_date
                    && abs($pledge->expected_date->diffInDays($line->txn_date, false)) <= self::DATE_WINDOW_DAYS;

                return $amountOk && $dateOk;
            })
            ->values();

        $forms = DonationForm::whereIn('status', [DonationFormStatus::Submitted->value, DonationFormStatus::AwaitingPayment->value])
            ->get()
            ->filter(fn (DonationForm $form) => abs((float) $form->amount - $amount) < 0.01)
            ->values();

        if ($pledges->count() + $forms->count() !== 1) {
            return null;
        }

        $confidence = MatchType::AmountDate->baseConfidence();

        if ($pledges->count() === 1) {
            $pledge = $pledges->first();

            return [
                'pledge_id' => $pledge->id,
                'match_type' => MatchType::AmountDate->value,
                'confidence' => $confidence,
                'reasons' => [
                    "Amount and date alone match outstanding pledge {$pledge->pledge_ref} within the ".self::DATE_WINDOW_DAYS.'-day expected window.',
                    'This line carries no sender phone or payer name — the sender is unconfirmed. Verify who paid before approving.',
                ],
            ];
        }

        $form = $forms->first();

        return [
            'donation_form_id' => $form->id,
            'match_type' => MatchType::AmountDate->value,
            'confidence' => $confidence,
            'reasons' => [
                "Amount alone matches open donation form {$form->reference}.",
                'This line carries no sender phone or payer name — the sender is unconfirmed. Verify who paid before approving.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function nameBasedRule(BankStatementLine $line, bool $requireAmountAndDate): ?array
    {
        // A TIPS credit with no extracted payer name carries only an institution
        // label — never fuzzy-match that against a donor name.
        if ($line->source_channel === 'tips' && ! $line->counterparty_name) {
            return null;
        }

        // Match against the parser-extracted payer name when present; otherwise
        // fall back to scanning the raw narration (CRDB has no structured name).
        $haystack = strtoupper(trim(($line->counterparty_name ?? '').' '.($line->narration ?? '')));
        if ($haystack === '') {
            return null;
        }

        $threshold = $requireAmountAndDate ? self::NAME_SIMILARITY_OK : self::NAME_SIMILARITY_STRONG;
        $best = null;
        $bestScore = 0.0;

        foreach (Pledge::outstanding()->with('donor:id,name,donor_code')->get() as $pledge) {
            if (! $pledge->donor) {
                continue;
            }

            $name = strtoupper($pledge->donor->name);
            if (! str_contains($haystack, $name)) {
                similar_text($name, substr($haystack, 0, 200), $percent);
                if ($percent < $threshold) {
                    continue;
                }
                $score = $percent;
            } else {
                $score = 100.0;
            }

            if ($requireAmountAndDate) {
                $amountOk = abs((float) $pledge->balance - (float) $line->amount) < 0.01
                    || abs((float) $pledge->amount - (float) $line->amount) < 0.01;
                $dateOk = $pledge->expected_date
                    && abs($pledge->expected_date->diffInDays($line->txn_date, false)) <= self::DATE_WINDOW_DAYS;

                if (! $amountOk || ! $dateOk) {
                    continue;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $pledge;
            }
        }

        if (! $best) {
            return null;
        }

        $type = $requireAmountAndDate ? MatchType::NameAmountDate : MatchType::Fuzzy;
        $reasons = [
            sprintf('Payer name resembles donor %s (%s) — %.0f%% similar.', $best->donor->name, $best->donor->donor_code, $bestScore),
        ];
        if ($requireAmountAndDate) {
            $reasons[] = "Amount matches pledge {$best->pledge_ref} within the ".self::DATE_WINDOW_DAYS.'-day expected window.';
        }

        return [
            'pledge_id' => $best->id,
            'match_type' => $type->value,
            'confidence' => $type->baseConfidence(),
            'reasons' => $reasons,
        ];
    }
}
