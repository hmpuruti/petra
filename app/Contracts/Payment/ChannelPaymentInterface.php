<?php

namespace App\Contracts\Payment;

use App\Models\PaymentRequest;
use Illuminate\Http\Client\PendingRequest;

/**
 * A mobile-money collection channel. Callbacks are treated purely as triggers:
 * the authoritative status is always re-fetched (verifyPayment) before anything
 * is written to the ledger, so an implementation is never obliged to trust an
 * inbound payload.
 */
interface ChannelPaymentInterface
{
    public function client(): PendingRequest;

    public function getToken(): ?string;

    public function initializePayment(PaymentRequest $request): ?PaymentInterface;

    public function getPayment(array $data): ?PaymentInterface;

    public function verifyPayment(PaymentInterface $payment): ?PaymentInterface;

    public function checkPaymentStatusByReference(string $reference): ?PaymentInterface;
}
