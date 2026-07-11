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
use Spatie\Activitylog\Models\Activity;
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

    public function test_webhook_settles_donation_at_the_gateway_amount(): void
    {
        $this->enableGateway();

        // Request and gateway agree — the donation records the gateway figure.
        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000010',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000010', 'SUCCESSFUL', ['amount' => 50_000]);

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000010'],
        ])->assertOk();

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Success, $request->status);

        $donation = Donation::find($request->donation_id);
        $this->assertSame(50000.0, (float) $donation->amount);
    }

    public function test_webhook_amount_mismatch_fails_request_and_records_no_donation(): void
    {
        $this->enableGateway();

        // The requester asked for 50k but the gateway confirms 40k — a mismatch.
        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000011',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000011', 'SUCCESSFUL', ['amount' => 40_000]);

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000011'],
        ])->assertOk();

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Failed, $request->status);
        $this->assertNull($request->donation_id);
        $this->assertSame(0, Donation::count());
        $this->assertStringContainsString('amount mismatch', (string) $request->response_message);
    }

    public function test_webhook_success_without_gateway_amount_stays_pending(): void
    {
        $this->enableGateway();

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000012',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        // Gateway reports SUCCESS but omits the amount — verification insufficient.
        $this->fakeGateway('PETRA-PAY-2026-000012', 'SUCCESSFUL', ['amount' => null]);

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000012'],
        ])->assertOk();

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Pending, $request->status);
        $this->assertNull($request->donation_id);
        $this->assertSame(0, Donation::count());
    }

    public function test_donor_matched_by_last_nine_digits_across_phone_formats(): void
    {
        $this->enableGateway();

        // Stored with country code, spaces and a plus; push carries a leading 0.
        $donor = Donor::factory()->create(['primary_phone' => '+255 744 123 456']);
        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000013',
            'amount' => 50_000,
            'phone' => '0744123456',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000013', 'SUCCESSFUL', ['amount' => 50_000]);

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000013'],
        ])->assertOk();

        $request->refresh();
        $donation = Donation::find($request->donation_id);
        $this->assertSame($donor->id, $donation->donor_id);
    }

    public function test_ambiguous_phone_match_lands_donation_anonymous(): void
    {
        $this->enableGateway();

        // Two donors share the same number — the gift must land anonymous.
        Donor::factory()->create(['primary_phone' => '0744123456']);
        Donor::factory()->create(['primary_phone' => '+255744123456']);

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000014',
            'amount' => 50_000,
            'phone' => '0744123456',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000014', 'SUCCESSFUL', ['amount' => 50_000]);

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000014'],
        ])->assertOk();

        $request->refresh();
        $donation = Donation::find($request->donation_id);
        $this->assertNotNull($donation);
        $this->assertNull($donation->donor_id);
    }

    public function test_expired_request_still_settles_a_confirmed_gateway_success(): void
    {
        $this->enableGateway();

        // Push expired an hour ago, but still within the grace window.
        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000020',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
            'expires_at' => now()->subHour(),
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000020', 'SUCCESSFUL');

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000020'],
        ])->assertOk();

        $request->refresh();
        // Money is never dropped — the confirmed gift settles despite expiry.
        $this->assertSame(PaymentRequestStatus::Success, $request->status);
        $this->assertNotNull($request->donation_id);
        $this->assertSame(1, Donation::count());

        // Within grace → no late-confirmation flag.
        $this->assertSame(0, Activity::where('description', 'late_gateway_confirmation')->count());
    }

    public function test_settlement_after_grace_window_settles_and_logs_a_warning(): void
    {
        $this->enableGateway();

        $grace = (int) config('petra.payment_request_grace_minutes');

        // Expired, and well past the grace window too.
        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-000021',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
            'expires_at' => now()->subMinutes($grace + 60),
        ]);

        $this->fakeGateway('PETRA-PAY-2026-000021', 'SUCCESSFUL');

        $this->postJson(route('webhooks.digicash'), [
            'data' => ['referenceId' => 'PETRA-PAY-2026-000021'],
        ])->assertOk();

        $request->refresh();
        // Still settles — never reject genuine money.
        $this->assertSame(PaymentRequestStatus::Success, $request->status);
        $this->assertNotNull($request->donation_id);

        // Past grace → a late-confirmation activity entry is recorded for review.
        $activity = Activity::where('description', 'late_gateway_confirmation')->first();
        $this->assertNotNull($activity);
        $this->assertSame($request->id, $activity->subject_id);
        $this->assertSame(PaymentRequest::class, $activity->subject_type);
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
