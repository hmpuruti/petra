<?php

namespace Tests\Feature;

use App\Enum\PaymentRequestStatus;
use App\Enum\Role;
use App\Models\Campaign;
use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
