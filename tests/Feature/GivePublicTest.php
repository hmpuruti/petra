<?php

namespace Tests\Feature;

use App\Enum\PaymentRequestStatus;
use App\Enum\Role;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Public mobile-giving front door: the signed /give page, the phone push, the
 * status poll, and the authenticated QR endpoints. The gateway is off in the
 * test environment, so a push must record the intent without any outbound HTTP.
 */
class GivePublicTest extends TestCase
{
    use RefreshDatabase;

    /** Any verified user may fetch the QR image (no extra capability required). */
    protected function verifiedUser(): User
    {
        return User::factory()->create([
            'role' => Role::FinanceOfficer,
            'is_super_admin' => false,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Turn the gateway on with dummy (test-only) credentials so enabled() is
     * true and the status poll re-verifies. These never leave the test process.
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

    /** A verify-by-reference response for a given reference and gateway status. */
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

    public function test_signed_give_page_loads_publicly_with_public_props(): void
    {
        $campaign = Campaign::factory()->create(['title' => 'Winter Warmth Appeal']);

        $url = URL::signedRoute('give.show', ['campaign' => $campaign->id, 'amount' => 25_000]);

        $this->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Give')
                ->where('context.title', 'Winter Warmth Appeal')
                ->where('context.suggested_amount', 25000)
                ->where('enabled', false)
                ->has('pushUrl'));
    }

    public function test_unsigned_give_page_is_rejected(): void
    {
        $this->get(route('give.show'))->assertForbidden();
    }

    public function test_expired_give_link_is_rejected(): void
    {
        $campaign = Campaign::factory()->create();

        $url = URL::temporarySignedRoute(
            'give.show',
            now()->addDays(config('petra.give_link_ttl_days')),
            ['campaign' => $campaign->id],
        );

        // Valid now.
        $this->get($url)->assertOk();

        // A day past the TTL, the temporary signature is rejected.
        $this->travel(config('petra.give_link_ttl_days') + 1)->days();
        $this->get($url)->assertForbidden();
    }

    public function test_status_reports_expired_for_pending_request_past_expiry(): void
    {
        $request = PaymentRequest::factory()->create([
            'status' => PaymentRequestStatus::Pending->value,
            'expires_at' => now()->subMinute(),
        ]);

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $this->getJson($url)
            ->assertOk()
            ->assertJson([
                'status' => 'Expired',
                'message' => __('give.status.expired_public'),
            ]);

        // Virtual only — the DB row stays Pending so a late settlement can land.
        $this->assertSame(PaymentRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_status_poll_settles_a_gateway_confirmed_success(): void
    {
        $this->enableGateway();

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-100001',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->fakeGateway('PETRA-PAY-2026-100001', 'SUCCESSFUL');

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $this->getJson($url)
            ->assertOk()
            ->assertJson(['status' => 'Success', 'message' => null]);

        // Settles exactly as via the webhook: request Success, donation recorded.
        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Success, $request->status);
        $this->assertNotNull($request->donation_id);
        $this->assertSame(1, Donation::count());
        $this->assertSame(50000.0, (float) Donation::find($request->donation_id)->amount);

        // Idempotent — a second poll (or a late webhook) records no second gift.
        $this->getJson($url)->assertOk()->assertJson(['status' => 'Success']);
        $this->assertSame(1, Donation::count());
    }

    public function test_status_poll_leaves_a_gateway_pending_request_untouched(): void
    {
        $this->enableGateway();

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-100002',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        // Gateway still processing — verify settles nothing.
        $this->fakeGateway('PETRA-PAY-2026-100002', 'PENDING');

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $this->getJson($url)
            ->assertOk()
            ->assertJson(['status' => 'Pending', 'message' => null]);

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Pending, $request->status);
        $this->assertNull($request->donation_id);
        $this->assertSame(0, Donation::count());
    }

    public function test_status_poll_degrades_gracefully_on_gateway_error(): void
    {
        $this->enableGateway();

        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-100003',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        // Every gateway call errors — the poll must still answer 200 with the
        // current status and never touch the row.
        Http::fake(['*' => Http::response('gateway down', 500)]);

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $this->getJson($url)
            ->assertOk()
            ->assertJson(['status' => 'Pending', 'message' => null]);

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Pending, $request->status);
        $this->assertNull($request->donation_id);
        $this->assertSame(0, Donation::count());
    }

    public function test_status_poll_settles_a_confirmed_success_past_expiry(): void
    {
        $this->enableGateway();

        // Push expired an hour ago; the gateway confirms success. The verify runs
        // BEFORE the virtual-Expired short-circuit, so this settles, not Expired.
        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-100004',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
            'expires_at' => now()->subHour(),
        ]);

        $this->fakeGateway('PETRA-PAY-2026-100004', 'SUCCESSFUL');

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $this->getJson($url)
            ->assertOk()
            ->assertJson(['status' => 'Success', 'message' => null]);

        $request->refresh();
        $this->assertSame(PaymentRequestStatus::Success, $request->status);
        $this->assertNotNull($request->donation_id);
        $this->assertSame(1, Donation::count());
    }

    public function test_status_poll_still_reports_expired_when_gateway_stays_pending(): void
    {
        $this->enableGateway();

        // Expired and the gateway is still pending → virtual Expired, row intact.
        $request = PaymentRequest::factory()->create([
            'reference' => 'PETRA-PAY-2026-100005',
            'amount' => 50_000,
            'phone' => '255745000111',
            'carrier' => 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
            'expires_at' => now()->subMinute(),
        ]);

        $this->fakeGateway('PETRA-PAY-2026-100005', 'PENDING');

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $this->getJson($url)
            ->assertOk()
            ->assertJson([
                'status' => 'Expired',
                'message' => __('give.status.expired_public'),
            ]);

        $this->assertSame(PaymentRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_status_poll_makes_no_http_call_when_payments_disabled(): void
    {
        // Gateway off (the test-env default) — the poll must never call out, so
        // the zero-outbound guarantee holds on the public give page.
        Config::set('services.digicash.enabled', false);
        Http::fake();

        $request = PaymentRequest::factory()->create([
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $this->getJson($url)
            ->assertOk()
            ->assertJson(['status' => 'Pending', 'message' => null]);

        Http::assertNothingSent();
    }

    public function test_push_records_request_and_sends_no_http_when_disabled(): void
    {
        Config::set('services.digicash.enabled', false);
        Http::fake();

        $campaign = Campaign::factory()->create();
        $url = URL::signedRoute('give.push', ['campaign' => $campaign->id]);

        $response = $this->postJson($url, [
            'phone' => '255745000111',
            'amount' => 25_000,
        ])->assertOk();

        Http::assertNothingSent();

        $request = PaymentRequest::first();
        $this->assertNotNull($request);
        $this->assertSame($campaign->id, $request->campaign_id);
        $this->assertSame(PaymentRequestStatus::Pending, $request->status);

        $response->assertJson([
            'reference' => $request->reference,
            'status' => 'Pending',
            'enabled' => false,
        ])->assertJsonStructure(['reference', 'status', 'status_url', 'enabled']);
    }

    public function test_push_rejects_unsupported_phone(): void
    {
        $url = URL::signedRoute('give.push');

        $this->postJson($url, [
            'phone' => '255999000111', // no supported carrier prefix
            'amount' => 25_000,
        ])->assertStatus(422)->assertJsonValidationErrors('phone');

        $this->assertSame(0, PaymentRequest::count());
    }

    public function test_status_without_signature_is_rejected(): void
    {
        $request = PaymentRequest::factory()->create([
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $this->getJson(route('give.status', $request->reference))->assertForbidden();
    }

    public function test_status_returns_status_name_without_leaking_details(): void
    {
        $request = PaymentRequest::factory()->create([
            'phone' => '255745000111',
            'amount' => 25_000,
            'status' => PaymentRequestStatus::Pending->value,
        ]);

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $response = $this->getJson($url)
            ->assertOk()
            ->assertJson(['status' => 'Pending', 'message' => null]);

        $encoded = $response->getContent();
        $this->assertStringNotContainsString('255745000111', $encoded);
        $this->assertStringNotContainsString('25000', $encoded);
    }

    public function test_status_exposes_generic_public_message_only_on_failure(): void
    {
        $request = PaymentRequest::factory()->create([
            'status' => PaymentRequestStatus::Failed->value,
            // A raw gateway message that must never reach the public.
            'response_message' => 'amount mismatch: requested 50000, gateway confirmed 40000',
        ]);

        $url = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);

        $response = $this->getJson($url)
            ->assertOk()
            ->assertJson([
                'status' => 'Failed',
                'message' => __('give.status.failed_public'),
            ]);

        $this->assertStringNotContainsString('amount mismatch', $response->getContent());
    }

    public function test_qr_endpoints_require_authentication(): void
    {
        $campaign = Campaign::factory()->create();

        $this->get(route('give-qr.campaign', $campaign->id))->assertRedirect(route('login'));
    }

    public function test_campaign_qr_returns_svg_for_comms_capable_user(): void
    {
        $campaign = Campaign::factory()->create();

        $fundraiser = User::factory()->create([
            'role' => Role::FundraisingOfficer,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($fundraiser)
            ->get(route('give-qr.campaign', $campaign->id))
            ->assertOk();

        $this->assertSame('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $response->getContent());
    }

    public function test_campaign_qr_is_forbidden_without_send_comms_capability(): void
    {
        $campaign = Campaign::factory()->create();

        $this->actingAs($this->verifiedUser())
            ->get(route('give-qr.campaign', $campaign->id))
            ->assertForbidden();
    }
}
