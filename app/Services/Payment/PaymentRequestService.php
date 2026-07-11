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
use App\Support\MpesaNumbers;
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
     * @param  array<string, mixed>  $data  amount, phone, campaign_id?, event_id?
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
            // The push is only worth polling for a short window; after this the
            // supporter's UI treats it as expired. Settlement stays tolerant of
            // late gateway confirmations regardless of this deadline.
            'expires_at' => now()->addMinutes(config('petra.payment_request_ttl_minutes')),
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
                $gatewayAmount = $payment->getAmount();

                // The gateway is the sole oracle for the money moved. A verify
                // that carries no amount is insufficient to settle: leave the
                // request Pending so a later trigger/poll can retry.
                if (empty($gatewayAmount)) {
                    Log::warning('Gateway confirmed success without an amount; leaving request Pending', [
                        'reference' => $locked->reference,
                    ]);

                    return $locked->fresh();
                }

                // The confirmed amount must match what was requested. A mismatch
                // means the supporter paid a different sum than the ledger would
                // record — fail the request and record NO donation.
                if (abs((float) $gatewayAmount - (float) $locked->amount) > 0.009) {
                    $locked->update([
                        'status' => PaymentRequestStatus::Failed->value,
                        'response_message' => sprintf(
                            'amount mismatch: requested %s, gateway confirmed %s',
                            $locked->amount,
                            $gatewayAmount,
                        ),
                    ]);

                    return $locked->fresh();
                }

                // Record against the GATEWAY amount — the authoritative figure.
                $donation = $this->recordDonation($locked, $payment, (float) $gatewayAmount);

                $locked->update([
                    'status' => PaymentRequestStatus::Success->value,
                    'donation_id' => $donation->id,
                    'gateway_payment_id' => $payment->getExternalReference() ?: $locked->gateway_payment_id,
                    'gateway_reference' => $payment->getChannelReference() ?: $locked->gateway_reference,
                    'response_message' => $payment->getMessage(),
                ]);

                // Money is never dropped: a confirmed success always settles.
                // But a confirmation arriving after the grace window is unusual —
                // flag it (log + activity trail) so finance can review it.
                $this->flagIfLate($locked->fresh());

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
     * A confirmed success always settles — money is never rejected for being
     * late. When it lands after expires_at + the grace window, though, record a
     * warning and an activity-log entry so finance can review the tail case.
     */
    private function flagIfLate(PaymentRequest $request): void
    {
        if ($request->expires_at === null) {
            return;
        }

        $grace = (int) config('petra.payment_request_grace_minutes');
        $deadline = $request->expires_at->copy()->addMinutes($grace);

        if (now()->lessThanOrEqualTo($deadline)) {
            return;
        }

        Log::warning('Gateway confirmed success after the grace window; settled anyway', [
            'reference' => $request->reference,
            'expires_at' => $request->expires_at->toIso8601String(),
            'grace_minutes' => $grace,
        ]);

        activity()
            ->performedOn($request)
            ->withProperties([
                'reference' => $request->reference,
                'expires_at' => $request->expires_at->toIso8601String(),
                'grace_minutes' => $grace,
            ])
            ->log('late_gateway_confirmation');
    }

    /**
     * Write the ledger entry via the maker-checker DonationService. The system
     * user is the recorder, so gifts at/above the approval threshold still land
     * Pending for a human checker — the gateway never bypasses maker-checker.
     */
    private function recordDonation(PaymentRequest $request, PaymentInterface $payment, float $amount): \App\Models\Donation
    {
        $donorId = $this->matchDonorByPhone($request->phone);

        return $this->donations->record([
            'donor_id' => $donorId,
            'amount' => $amount,
            'channel' => PhoneCarrier::toDonationChannel($request->carrier)->value,
            'reference' => $request->reference,
            'external_txn_id' => $payment->getChannelReference() ?: $payment->getExternalReference(),
            'campaign_id' => $request->campaign_id,
            'event_id' => $request->event_id,
            'paid_at' => now()->toDateString(),
        ], $this->systemRecorder());
    }

    /**
     * Match a donor by the last 9 digits of their phone (both sides normalised
     * to digits only), so a stored '+255 744 123 456' matches a push phone of
     * '0744123456'. Returns null (anonymous gift) when no donor matches, and
     * also when more than one donor shares the number — an ambiguous match must
     * not silently attribute the gift to the wrong person.
     */
    private function matchDonorByPhone(?string $phone): ?int
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        // Petra's own M-Pesa numbers are never a donor.
        if (MpesaNumbers::isSelf($digits)) {
            return null;
        }

        $last9 = substr($digits, -9);

        // Normalise on the PHP side so the match is identical across the SQLite
        // test database and the MariaDB runtime (a portable digits-only REGEXP is
        // not available in both). Stored numbers carry separators/country codes,
        // so the comparison strips non-digits on each candidate. This is a rare
        // settlement-time lookup over a modest donor set.
        $ids = Donor::whereNotNull('primary_phone')
            ->pluck('primary_phone', 'id')
            ->filter(fn ($stored) => substr(preg_replace('/\D/', '', (string) $stored), -9) === $last9)
            ->keys();

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    /**
     * The non-interactive actor credited as the maker for gateway-driven gifts.
     * Resolved (and created once) by a reserved email so created_by is always a
     * real user and the audit trail stays intact.
     */
    private function systemRecorder(): User
    {
        return User::updateOrCreate(
            ['email' => 'system@petra.local'],
            [
                'name' => 'DigiCash Gateway',
                'password' => bcrypt(bin2hex(random_bytes(16))),
                'role' => Role::FinanceOfficer->value,
                'is_super_admin' => false,
                'status' => 1,
            ],
        );
    }
}
