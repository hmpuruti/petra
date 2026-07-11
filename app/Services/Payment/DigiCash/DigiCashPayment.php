<?php

namespace App\Services\Payment\DigiCash;

use App\Contracts\Payment\PaymentInterface;
use App\Enum\PaymentRequestStatus;

/**
 * A read model over a DigiCash payment. Callbacks arrive nested under `data`;
 * status-query responses are sometimes flat — get() tolerates both so the
 * settlement path never has to care which shape it received.
 */
class DigiCashPayment implements PaymentInterface
{
    public function __construct(public array $attributes) {}

    private function get(string $key): mixed
    {
        return data_get($this->attributes, "data.{$key}") ?? data_get($this->attributes, $key);
    }

    public function getId(): string
    {
        return (string) ($this->get('id') ?? '');
    }

    public function getPaymentId(): string
    {
        return (string) ($this->get('partnerTransactionId') ?? '');
    }

    public function getStatus(): PaymentRequestStatus
    {
        return match (strtoupper((string) $this->get('status'))) {
            'SUCCESSFUL', 'SUCCESS' => PaymentRequestStatus::Success,
            'FAILED', 'FAILURE' => PaymentRequestStatus::Failed,
            default => PaymentRequestStatus::Pending,
        };
    }

    public function getReference(): string
    {
        return (string) ($this->get('referenceId') ?? '');
    }

    public function getExternalReference(): ?string
    {
        return (string) ($this->get('id') ?? '');
    }

    public function getAmount(): float
    {
        return (float) ($this->get('amount') ?? 0);
    }

    public function getMobile(): string
    {
        $mobile = (string) ($this->get('phone') ?? '');

        return $mobile === '' ? '' : '0'.substr($mobile, -9);
    }

    public function getChannelReference(): ?string
    {
        return (string) ($this->get('partnerTransactionId') ?? '');
    }

    public function getMessage(): ?string
    {
        return (string) ($this->get('message') ?? $this->get('remarks') ?? $this->get('status') ?? '');
    }
}
