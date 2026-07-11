<?php

namespace App\Services\Payment\DigiCash;

use App\Contracts\Payment\ChannelPaymentInterface;
use App\Contracts\Payment\PaymentInterface;
use App\Models\PaymentRequest;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * DigiCash collections. Auth is a client-id/secret pair exchanged for a cached
 * bearer token, refreshed on a 401. Callbacks are NOT signature-verified by the
 * gateway — they are treated purely as triggers: the authoritative status is
 * always re-fetched (verifyPayment / checkPaymentStatusByReference) before
 * anything is written to the ledger.
 */
class DigiCashDriver implements ChannelPaymentInterface
{
    private const TOKEN_CACHE_KEY = 'digicash.id_token';

    private ?string $client_id;

    private ?string $client_secret;

    private ?string $base_url;

    private ?string $webhook_url;

    private array $service_ids;

    private int $token_cache_buffer;

    public function __construct()
    {
        $this->client_id = config('services.digicash.client_id');
        $this->client_secret = config('services.digicash.client_secret');
        $this->base_url = config('services.digicash.base_url');
        $this->webhook_url = config('services.digicash.webhook_url');
        $this->service_ids = config('services.digicash.service_ids', []);
        $this->token_cache_buffer = (int) config('services.digicash.token_cache_buffer', 60);
    }

    public function client(): PendingRequest
    {
        return Http::baseUrl((string) $this->base_url)
            ->acceptJson()
            ->asJson()
            ->timeout(30);
    }

    public function getToken(): ?string
    {
        $token = Cache::get(self::TOKEN_CACHE_KEY);
        if ($token) {
            return $token;
        }

        return $this->refreshToken();
    }

    private function refreshToken(): ?string
    {
        $response = $this->client()->withHeaders([
            'X-DC-CLIENT-ID' => $this->client_id,
            'X-DC-CLIENT-SECRET' => $this->client_secret,
        ])->post('/api/client/authenticate');

        if ($response->successful()) {
            $token = data_get($response->json(), 'data.id_token');
            $expiry = (int) data_get($response->json(), 'data.expiryTime', 3600);

            if ($token) {
                Cache::put(self::TOKEN_CACHE_KEY, $token, max(60, $expiry - $this->token_cache_buffer));

                return $token;
            }
        }

        Log::error('DigiCash authentication failed', [
            'status' => $response->status(),
            ...$this->safeResponseFields($response),
        ]);

        throw new \RuntimeException('DigiCash authentication failed.');
    }

    /** Bearer request with a single retry after a token refresh on 401. */
    private function requestWithToken(string $method, string $path, array $payload = []): Response
    {
        $response = $this->sendAuthenticatedRequest($this->getToken(), $method, $path, $payload);

        if ($response->status() === 401) {
            Cache::forget(self::TOKEN_CACHE_KEY);
            $response = $this->sendAuthenticatedRequest($this->getToken(), $method, $path, $payload);
        }

        return $response;
    }

    private function sendAuthenticatedRequest(?string $token, string $method, string $path, array $payload): Response
    {
        $client = $this->client()->withToken($token);

        return match (strtolower($method)) {
            'get' => $client->get($path, $payload),
            default => $client->post($path, $payload),
        };
    }

    public function initializePayment(PaymentRequest $request): ?DigiCashPayment
    {
        try {
            $payload = [
                'amount' => (int) $request->amount,
                'serviceId' => $this->serviceIdForCarrier($request->carrier),
                'phone' => substr($request->phone, -9),
                'referenceId' => $request->reference,
            ];

            // A misconfigured webhook URL must not take payments down — the
            // gateway validates it and rejects the whole init. Polling covers
            // settlement when no webhook is registered.
            if ($this->webhook_url && filter_var($this->webhook_url, FILTER_VALIDATE_URL)) {
                $payload['webhookURL'] = $this->webhook_url;
            } elseif ($this->webhook_url) {
                Log::warning('DIGICASH_WEBHOOK_URL is not a valid URL; initiating without a webhook.', [
                    'webhook_url' => $this->webhook_url,
                ]);
            }

            $response = $this->requestWithToken('post', '/api/client/payments/init', $payload);

            if ($response->successful()) {
                return new DigiCashPayment($response->json());
            }

            Log::warning('DigiCash payment init rejected', [
                'reference' => $request->reference,
                'status' => $response->status(),
                ...$this->safeResponseFields($response),
            ]);
        } catch (\Exception $exception) {
            Log::error('DigiCash payment init failed', [
                'reference' => $request->reference,
                'error' => $exception->getMessage(),
            ]);
        }

        return null;
    }

    public function getPayment(array $data): DigiCashPayment
    {
        return new DigiCashPayment($data);
    }

    /** The authoritative status, straight from the gateway. */
    public function verifyPayment(PaymentInterface $payment): ?DigiCashPayment
    {
        return $this->checkPaymentStatusByReference($payment->getReference());
    }

    public function checkPaymentStatusByReference(string $reference): ?DigiCashPayment
    {
        return $this->fetchPayment("/api/client/payments/transactions/reference/{$reference}");
    }

    private function fetchPayment(string $path): ?DigiCashPayment
    {
        try {
            $response = $this->requestWithToken('get', $path);

            if ($response->successful()) {
                return new DigiCashPayment($response->json());
            }

            Log::warning('DigiCash status query failed', [
                'path' => $path,
                'status' => $response->status(),
            ]);
        } catch (\Exception $exception) {
            Log::error('DigiCash status query error', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * A whitelisted, log-safe view of a gateway error response. The raw body may
     * carry PII (phone numbers) or credentials — only the gateway's own `code`
     * and `message` fields are surfaced, and only when present.
     *
     * @return array<string, mixed>
     */
    private function safeResponseFields(Response $response): array
    {
        $body = $response->json();
        $fields = [];

        if (is_array($body)) {
            $code = data_get($body, 'code') ?? data_get($body, 'data.code');
            $message = data_get($body, 'message') ?? data_get($body, 'data.message');

            if ($code !== null) {
                $fields['code'] = $code;
            }
            if ($message !== null) {
                $fields['message'] = $message;
            }
        }

        return $fields;
    }

    private function serviceIdForCarrier(string $carrier): int
    {
        $serviceId = $this->service_ids[$carrier] ?? null;

        if (! $serviceId) {
            throw new \UnexpectedValueException("No DigiCash service id configured for carrier [{$carrier}].");
        }

        return (int) $serviceId;
    }
}
