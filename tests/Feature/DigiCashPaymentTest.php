<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\PaymentRequestStatus;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\PaymentRequest;
use App\Services\Payment\PaymentRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DigiCashPaymentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Turn the gateway on with dummy (test-only) credentials so enabled() is
     * true. These are not secrets — they never leave the test process.
     */
    private function enableGateway(): void
    {
        Config::set('services.digicash.enabled', true);
        Config::set('services.digicash.client_id', 'test-client');
        Config::set('services.digicash.client_secret', 'test-secret');
        Config::set('services.digicash.base_url', 'https://gw.test');
        Config::set('services.digicash.service_ids', [
            'mpesa' => 101, 'tigo' => 102, 'airtel' => 103, 'halopesa' => 104,
        ]);
        Cache::flush();
    }

    /** A successful verify-by-reference response for a given reference. */
    private function fakeGateway(string $reference, string $status, array $overrides = []): void
    {
        Http::fake([
            'https://gw.test/api/client/authenticate' => Http::response([
                'data' => ['id_token' => 'tok-123', 'expiryTime' => 3600],
            ]),
            "https://gw.test/api/client/payments/transactions/reference/{$reference}" => Http::response([
                'data' => array_merge([
                    'id' => 'gw-pay-1',
                    'referenceId' => $reference,
                    'status' => $status,
                    'amount' => 50_000,
                    'phone' => '255745000111',
                    'partnerTransactionId' => 'MPESA-XYZ-1',
                    'paymentMethod' => 'mpesa',
                    'message' => 'ok',
                ], $overrides),
            ]),
        ]);
    }

    public function test_webhook_settles_success_and_attaches_donor_by_phone(): void
    {
        $this->enableGateway();

        $donor = Donor::factory()->create(['primary_phone' => '255745000111']);
        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000001',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000001', 'SUCCESSFUL');

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000001', 'status' => 'SUCCESSFUL'],
        ])->assertOk()->assertJson(['received' => true]);

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Success, $request->status);
        $this->assertNotNull($request->donation_id);

        $donation = Donation::find($request->donation_id);
        $this->assertSame($donor->id, $donation->donor_id);
        $this->assertSame('PETRA-PAY-2026-000001', $donation->reference);
        $this->assertSame('MPESA-XYZ-1', $donation->external_txn_id);
        $this->assertSame(DonationChannel::Mpesa, $donation->channel);
        // Below the 1M threshold → posted straight away.
        $this->assertSame(DonationStatus::Posted, $donation->status);
    }

    public function test_webhook_success_records_anonymous_donation_when_no_donor_matches(): void
    {
        $this->enableGateway();

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000002',
            'amount' => 50_000,
            'phone' => '255745999888',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000002', 'SUCCESSFUL');

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000002'],
        ])->assertOk();

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Success, $request->status);

        $donation = Donation::find($request->donation_id);
        $this->assertNull($donation->donor_id);
        $this->assertSame('PETRA-PAY-2026-000002', $donation->reference);
    }

    public function test_large_gateway_gift_lands_pending_for_maker_checker(): void
    {
        $this->enableGateway();

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000003',
            'amount' => 1_500_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000003', 'SUCCESSFUL', ['amount' => 1_500_000]);

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000003'],
        ])->assertOk();

        $request->refresh();
        $donation = Donation::find($request->donation_id);
        $this->assertSame(DonationStatus::Pending, $donation->status);
    }

    public function test_webhook_replay_is_idempotent(): void
    {
        $this->enableGateway();

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000004',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000004', 'SUCCESSFUL');

        $payload = ['data' => ['referenceId' => 'PETRA-PAY-2026-000004']];

        $this->postJson(route('webhooks.digicash'), $payload)->assertOk();
        $this->postJson(route('webhooks.digicash'), $payload)->assertOk();

        $this->assertSame(1, Donation::count());
        $this->assertSame(1, PaymentRequest::where('status', PaymentRequestStatus::Success->value)->count());
    }

    public function test_webhook_failure_marks_failed_with_no_donation(): void
    {
        $this->enableGateway();

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000005',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000005', 'FAILED');

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000005'],
        ])->assertOk();

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Failed, $request->status);
        $this->assertNull($request->donation_id);
        $this->assertSame(0, Donation::count());
    }

    public function test_webhook_for_unknown_reference_returns_200_and_settles_nothing(): void
    {
        $this->enableGateway();
        Http::fake(); // any HTTP call would be an error — none should occur.

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-999999'],
        ])->assertOk()->assertJson(['received' => true]);

        Http::assertNothingSent();
        $this->assertSame(0, Donation::count());
    }

    public function test_disabled_mode_initiate_creates_pending_row_and_sends_no_http(): void
    {
        // Gateway explicitly disabled (default). No creds.
        Config::set('services.digicash.enabled', false);
        Config::set('services.digicash.client_id', null);
        Config::set('services.digicash.client_secret', null);
        Http::fake();

        $service = app(PaymentRequestService::class);

        $request = $service->initiate([
            'amount' => 50_000,
            'phone' => '255745000111',
        ]);

        Http::assertNothingSent();
        $this->assertSame(PaymentRequestStatus::Pending, $request->status);
        $this->assertSame('gateway disabled — sandbox scaffold', $request->response_message);
        $this->assertNull($request->donation_id);
        $this->assertFalse($service->enabled());
    }

    public function test_enabled_requires_both_flag_and_credentials(): void
    {
        $service = app(PaymentRequestService::class);

        Config::set('services.digicash.enabled', true);
        Config::set('services.digicash.client_id', '');
        Config::set('services.digicash.client_secret', '');
        $this->assertFalse($service->enabled());

        Config::set('services.digicash.client_id', 'id');
        Config::set('services.digicash.client_secret', 'secret');
        $this->assertTrue($service->enabled());

        Config::set('services.digicash.enabled', false);
        $this->assertFalse($service->enabled());
    }
}
