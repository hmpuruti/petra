<?php

namespace App\Services;

use App\Enum\DonationStatus;
use App\Enum\Language;
use App\Enum\ReceiptStatus;
use App\Models\Donation;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Sequential, auditable receipts (spec 5G). One active receipt per donation;
 * numbers come from the shared ReferenceGenerator (PETRA/RCPT/YYYY/NNNNNN) so
 * the register is gap-free. Voiding keeps the number with reason + approver;
 * receipts are never deleted. PDF rendering is deferred (dompdf not installed
 * yet) — receipts print from a dedicated printable view.
 */
class ReceiptService
{
    public function __construct(protected ReferenceGenerator $references) {}

    public function issue(Donation $donation, User $issuer, ?Language $language = null): Receipt
    {
        if (! $donation->status->isEffective()) {
            throw new InvalidArgumentException(__('receipts.errors.not_effective'));
        }

        if ($donation->receipt_id && ! $donation->receipt?->isVoided()) {
            throw new InvalidArgumentException(__('receipts.errors.already_receipted'));
        }

        return DB::transaction(function () use ($donation, $issuer, $language) {
            $receipt = Receipt::create([
                'receipt_no' => $this->references->receiptNumber(),
                'donation_id' => $donation->id,
                'donor_id' => $donation->donor_id,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'channel' => $donation->channel?->value,
                'reference' => $donation->reference,
                'campaign_id' => $donation->campaign_id,
                'fund_id' => $donation->fund_id,
                'language' => ($language ?? Language::English)->value,
                'status' => ReceiptStatus::Issued->value,
                'issued_at' => now(),
                'issued_by' => $issuer->id,
                'sent_log' => [],
            ]);

            $donation->update([
                'receipt_id' => $receipt->id,
                'status' => DonationStatus::Receipted->value,
            ]);

            activity()
                ->performedOn($receipt)
                ->causedBy($issuer)
                ->withProperties(['donation' => $donation->donation_code])
                ->log('receipt_issued');

            return $receipt;
        });
    }

    /**
     * Void a receipt with a reason. The donation returns to Posted so a
     * corrected receipt can be issued; the voided number stays in the register.
     */
    public function void(Receipt $receipt, User $approver, string $reason): Receipt
    {
        if ($receipt->isVoided()) {
            return $receipt;
        }

        return DB::transaction(function () use ($receipt, $approver, $reason) {
            $receipt->update([
                'status' => ReceiptStatus::Voided->value,
                'voided_by' => $approver->id,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            $receipt->donation?->update([
                'receipt_id' => null,
                'status' => DonationStatus::Posted->value,
            ]);

            activity()
                ->performedOn($receipt)
                ->causedBy($approver)
                ->withProperties(['reason' => $reason])
                ->log('receipt_voided');

            return $receipt;
        });
    }

    /**
     * Record a (re)send of the receipt through a channel — the resend history
     * required by spec 5G.
     */
    public function recordSend(Receipt $receipt, string $channel, User $user): Receipt
    {
        $log = $receipt->sent_log ?? [];
        $log[] = [
            'channel' => $channel,
            'by' => $user->name,
            'at' => now()->toDateTimeString(),
        ];

        $receipt->update(['sent_log' => $log]);

        return $receipt;
    }
}
