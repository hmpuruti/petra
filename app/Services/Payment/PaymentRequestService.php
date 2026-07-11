<?php

namespace App\Services\Payment;

use App\Contracts\Payment\PaymentInterface;
use App\Enum\PaymentRequestStatus;
use App\Enum\Role;
use App\Models\Donor;
use App\Models\PaymentRequest;
use App\Models\User;
use App\Services\DonationService;
use App\Services\Payment\DigiCash\DigiCashDriver;
use App\Services\ReferenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Orchestrates a mobile-money payment request from creation, through the
 * gateway push, to settlement into a Donation.
 *
 * Two invariants hold everywhere:
 *   1. Nothing hits the gateway unless enabled() — configured credentials AND
 *      an explicit enable flag. Disabled, initiate() still records the request
 *      so the sandbox flow is observable, but never makes an HTTP call.
 *   2. The gateway is the sole oracle. A callback is only a trigger; settlement
 *      always runs off a re-verified PaymentInterface, never a callback body.
 */
class PaymentRequestService
{
    public function __construct(
        protected ReferenceGenerator $references,
        protected DonationService $donations,
        protected DigiCashDriver $driver,
    ) {}

    /**
     * Live payments are only possible when the enable flag is on AND both
     * credentials are present. Either missing → the scaffold stays inert.
     */
    public function enabled(): bool
    {
        $clientId = (string) config('services.digicash.client_id');
        $clientSecret = (string) config('services.digicash.client_secret');

        return (bool) config('services.digicash.enabled')
            && $clientId !== ''
            && $clientSecret !== '';
    }

    /**
     * Create the payment request row, then — only when enabled — push it to the
     * gateway. A gateway failure never surfaces to the public caller: the row is
     * marked Failed with a message instead.
     *
     * @param  array<string, mixed>  $data  amount, phone, campaign_id?, event_id?, expires_at?
     */
    public function initiate(array $data): PaymentRequest
    {
        $request = PaymentRequest::create([
            'reference' => $this->references->paymentReference(),
            'amount' => $data['amount'],
            'phone' => $data['phone'],
            'carrier' => PhoneCarrier::detect($data['phone'] ?? null) ?? 'unknown',
            'status' => PaymentRequestStatus::Pending->value,
            'campaign_id' => $data['campaign_id'] ?? null,
            'event_id' => $data['event_id'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        if (! $this->enabled()) {
            $request->update([
                'response_message' => 'gateway disabled — sandbox scaffold',
            ]);

            return $request->fresh();
        }

        try {
            $payment = $this->driver->initializePayment($request);

            if ($payment === null) {
                $request->update([
                    'status' => PaymentRequestStatus::Failed->value,
                    'response_message' => 'The payment could not be initiated.',
                ]);

                return $request->fresh();
            }

            $request->update([
                'gateway_payment_id' => $payment->getExternalReference(),
                'gateway_reference' => $payment->getChannelReference(),
                'response_message' => $payment->getMessage(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Payment request initiation failed', [
                'reference' => $request->reference,
                'error' => $e->getMessage(),
            ]);

            $request->update([
                'status' => PaymentRequestStatus::Failed->value,
                'response_message' => 'The payment could not be initiated.',
            ]);
        }

        return $request->fresh();
    }

    /**
     * Re-verify with the gateway, then settle. This is the trigger-only path the
     * webhook uses: no payload is trusted, the status is fetched fresh.
     */
    public function verifyAndSettle(PaymentRequest $request): PaymentRequest
    {
        if ($request->isTerminal()) {
            return $request;
        }

        $payment = $this->driver->verifyPayment($this->driver->getPayment([
            'referenceId' => $request->reference,
        ]));

        if ($payment === null) {
            // Gateway unreachable / unknown — leave the request Pending so a
            // later trigger (or polling) can retry. Nothing is written.
            return $request;
        }

        return $this->settle($request, $payment);
    }

    /**
     * Settle a request against a gateway-verified payment. Idempotent under a
     * row lock: a terminal request stays terminal. On confirmed success the
     * Donation is recorded (donor attached by exact phone match when known,
     * anonymous otherwise); on failure the request is marked Failed.
     */
    public function settle(PaymentRequest $request, PaymentInterface $payment): PaymentRequest
    {
        return DB::transaction(function () use ($request, $payment) {
            /** @var PaymentRequest $locked */
            $locked = PaymentRequest::whereKey($request->getKey())->lockForUpdate()->first();

            if ($locked->isTerminal()) {
                return $locked;
            }

            $status = $payment->getStatus();

            if ($status === PaymentRequestStatus::Success) {
                $donation = $this->recordDonation($locked, $payment);

                $locked->update([
                    'status' => PaymentRequestStatus::Success->value,
                    'donation_id' => $donation->id,
                    'gateway_payment_id' => $payment->getExternalReference() ?: $locked->gateway_payment_id,
                    'gateway_reference' => $payment->getChannelReference() ?: $locked->gateway_reference,
                    'response_message' => $payment->getMessage(),
                ]);

                return $locked->fresh();
            }

            if ($status === PaymentRequestStatus::Failed) {
                $locked->update([
                    'status' => PaymentRequestStatus::Failed->value,
                    'response_message' => $payment->getMessage(),
                ]);

                return $locked->fresh();
            }

            // Still pending at the gateway — nothing settles yet.
            return $locked->fresh();
        });
    }

    /**
     * Write the ledger entry via the maker-checker DonationService. The system
     * user is the recorder, so gifts at/above the approval threshold still land
     * Pending for a human checker — the gateway never bypasses maker-checker.
     */
    private function recordDonation(PaymentRequest $request, PaymentInterface $payment): \App\Models\Donation
    {
        $donorId = $this->matchDonorByPhone($request->phone);

        return $this->donations->record([
            'donor_id' => $donorId,
            'amount' => $request->amount,
            'channel' => PhoneCarrier::toDonationChannel($request->carrier)->value,
            'reference' => $request->reference,
            'external_txn_id' => $payment->getChannelReference() ?: $payment->getExternalReference(),
            'campaign_id' => $request->campaign_id,
            'event_id' => $request->event_id,
            'paid_at' => now()->toDateString(),
        ], $this->systemRecorder());
    }

    /**
     * Exact match on donors.primary_phone; null (anonymous gift) when none.
     */
    private function matchDonorByPhone(?string $phone): ?int
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return null;
        }

        return Donor::where('primary_phone', $phone)->value('id');
    }

    /**
     * The non-interactive actor credited as the maker for gateway-driven gifts.
     * Resolved (and created once) by a reserved email so created_by is always a
     * real user and the audit trail stays intact.
     */
    private function systemRecorder(): User
    {
        return User::firstOrCreate(
            ['email' => 'system@petra.local'],
            [
                'name' => 'DigiCash Gateway',
                'password' => bcrypt(bin2hex(random_bytes(16))),
                'role' => Role::SystemAdmin->value,
                'is_super_admin' => true,
                'status' => 1,
            ],
        );
    }
}
