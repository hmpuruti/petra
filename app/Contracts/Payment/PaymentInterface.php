<?php

namespace App\Contracts\Payment;

use App\Enum\PaymentRequestStatus;

/**
 * A read model over a gateway payment — whether it arrived on a callback body
 * or was re-fetched by a status query. Everything the settlement path needs to
 * know about a payment is exposed here so the service never touches raw gateway
 * JSON directly.
 */
interface PaymentInterface
{
    public function getId(): string;

    public function getPaymentId(): string;

    public function getStatus(): PaymentRequestStatus;

    public function getReference(): string;

    public function getExternalReference(): ?string;

    public function getAmount(): float;

    public function getMobile(): string;

    public function getChannelReference(): ?string;

    public function getMessage(): ?string;
}
