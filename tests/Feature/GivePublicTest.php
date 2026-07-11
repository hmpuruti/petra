<?php

namespace Tests\Feature;

use App\Enum\DonationFormStatus;
use App\Enum\PaymentRequestStatus;
use App\Enum\Role;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\DonationForm;
use App\Models\Donor;
use App\Models\Fund;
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

    /** A submitted/awaiting donation form quoting a PETRA reference. */
    private function makeForm(array $attrs = []): DonationForm
    {
        return DonationForm::create([
            'reference' => 'PETRA-2026-000001',
            'donor_name' => 'Form Donor',
            'amount' => 50_000,
            'currency' => 'TZS',
            'purpose' => 1,
            'status' => DonationFormStatus::AwaitingPayment->value,
            ...$attrs,
        ]);
    }

    /**
     * Push (name/reference optional) and then settle the resulting request
     * against a gateway-confirmed success. Returns the fresh PaymentRequest.
     */
    private function pushAndSettle(array $payload): PaymentRequest
    {
        // Push while disabled (no outbound HTTP), exactly like the sandbox flow,
        // so the request records cleanly; then enable + fake for settlement.
        Config::set('services.digicash.enabled', false);

        $pushUrl = URL::signedRoute('give.push');
        $response = $this->postJson($pushUrl, [
            'phone' => '255745000111',
            'amount' => 50_000,
            ...$payload,
        ])->assertOk();

        $request = PaymentRequest::where('reference', $response->json('reference'))->firstOrFail();

        $this->enableGateway();
        $this->fakeGateway($request->reference, 'SUCCESSFUL');

        $statusUrl = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);
        $this->getJson($statusUrl)->assertOk()->assertJson(['status' => 'Success']);

        return $request->fresh();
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

    public function test_push_accepts_name_and_reference_and_stores_both(): void
    {
        Config::set('services.digicash.enabled', false);
        Http::fake();

        $form = $this->makeForm();

        $url = URL::signedRoute('give.push');

        // A lower-case, whitespace-padded reference resolves after trim+uppercase.
        $this->postJson($url, [
            'phone' => '255745000111',
            'amount' => 25_000,
            'name' => 'Amina Hassan',
            'reference' => '  petra-2026-000001 ',
        ])->assertOk();

        $request = PaymentRequest::firstOrFail();
        $this->assertSame('Amina Hassan', $request->donor_name);
        $this->assertSame($form->id, $request->donation_form_id);
    }

    public function test_push_rejects_unknown_reference(): void
    {
        $url = URL::signedRoute('give.push');

        $this->postJson($url, [
            'phone' => '255745000111',
            'amount' => 25_000,
            'reference' => 'PETRA-2026-999999',
        ])->assertStatus(422)->assertJsonValidationErrors('reference');

        $this->assertSame(0, PaymentRequest::count());
    }

    public function test_push_rejects_reference_to_a_closed_form(): void
    {
        $this->makeForm(['status' => DonationFormStatus::Matched->value]);

        $url = URL::signedRoute('give.push');

        $this->postJson($url, [
            'phone' => '255745000111',
            'amount' => 25_000,
            'reference' => 'PETRA-2026-000001',
        ])->assertStatus(422)->assertJsonValidationErrors('reference');

        $this->assertSame(0, PaymentRequest::count());
    }

    public function test_settle_with_linked_form_carries_donor_fund_and_marks_matched(): void
    {
        $fund = Fund::factory()->create();
        $donor = Donor::factory()->create();
        $campaign = Campaign::factory()->create();

        $form = $this->makeForm([
            'donor_id' => $donor->id,
            'fund_id' => $fund->id,
            'campaign_id' => $campaign->id,
        ]);

        $request = $this->pushAndSettle(['reference' => 'PETRA-2026-000001']);

        $donation = Donation::findOrFail($request->donation_id);
        $this->assertSame($form->id, $donation->donation_form_id);
        $this->assertSame($donor->id, $donation->donor_id);
        $this->assertSame($fund->id, $donation->fund_id);
        $this->assertSame($campaign->id, $donation->campaign_id);
        // Gateway amount stays authoritative.
        $this->assertSame(50000.0, (float) $donation->amount);

        $this->assertSame(DonationFormStatus::Matched, $form->fresh()->status);
    }

    public function test_settle_with_donorless_form_and_name_creates_and_backfills_donor(): void
    {
        $form = $this->makeForm(['donor_id' => null]);

        $request = $this->pushAndSettle([
            'name' => 'Neema Mushi',
            'reference' => 'PETRA-2026-000001',
        ]);

        $donation = Donation::findOrFail($request->donation_id);
        $donor = Donor::findOrFail($donation->donor_id);
        $this->assertSame('Neema Mushi', $donor->name);
        $this->assertSame('255745000111', $donor->primary_phone);

        // The form's donor_id is backfilled with the resolved donor.
        $this->assertSame($donor->id, $form->fresh()->donor_id);
        $this->assertSame(DonationFormStatus::Matched, $form->fresh()->status);
    }

    public function test_settle_with_name_and_no_match_creates_donor_and_reuses_it_next_time(): void
    {
        // Phone matches nobody (no donors), name attributes and creates a donor.
        $request = $this->pushAndSettle(['name' => 'Baraka Juma']);

        $donation = Donation::findOrFail($request->donation_id);
        $donor = Donor::findOrFail($donation->donor_id);
        $this->assertSame('Baraka Juma', $donor->name);
        $this->assertSame('255745000111', $donor->primary_phone);
        $this->assertSame(1, Donor::count());

        // A later gift under the same normalised name reuses the donor — no dupe.
        $second = $this->pushAndSettle(['name' => '  baraka   juma ']);
        $this->assertSame($donor->id, Donation::findOrFail($second->donation_id)->donor_id);
        $this->assertSame(1, Donor::where('name', 'like', '%araka%')->count());
    }

    public function test_settle_prefers_phone_match_over_name(): void
    {
        $existing = Donor::factory()->create([
            'name' => 'Existing Donor',
            'primary_phone' => '255745000111',
        ]);

        $request = $this->pushAndSettle(['name' => 'A Different Name']);

        $this->assertSame($existing->id, Donation::findOrFail($request->donation_id)->donor_id);
        // No donor created for the typed name — phone match wins.
        $this->assertSame(1, Donor::count());
    }

    public function test_settle_without_name_or_match_is_anonymous(): void
    {
        $request = $this->pushAndSettle([]);

        $this->assertNull(Donation::findOrFail($request->donation_id)->donor_id);
        $this->assertSame(0, Donor::count());
    }

    public function test_settle_records_without_form_link_when_form_raced_to_matched(): void
    {
        Config::set('services.digicash.enabled', false);

        $form = $this->makeForm();

        // Push captures the (still-open) form...
        $pushUrl = URL::signedRoute('give.push');
        $reference = $this->postJson($pushUrl, [
            'phone' => '255745000111',
            'amount' => 50_000,
            'reference' => 'PETRA-2026-000001',
        ])->assertOk()->json('reference');

        $request = PaymentRequest::where('reference', $reference)->firstOrFail();
        $this->assertSame($form->id, $request->donation_form_id);

        // ...but reconciliation settles the form before the gateway confirms.
        $form->update(['status' => DonationFormStatus::Matched->value]);

        $this->enableGateway();
        $this->fakeGateway($request->reference, 'SUCCESSFUL');
        $statusUrl = URL::signedRoute('give.status', ['paymentRequest' => $request->reference]);
        $this->getJson($statusUrl)->assertOk()->assertJson(['status' => 'Success']);

        // The gift is still recorded, just without the form link.
        $donation = Donation::findOrFail($request->fresh()->donation_id);
        $this->assertNull($donation->donation_form_id);
        // The form is untouched by settlement.
        $this->assertSame(DonationFormStatus::Matched, $form->fresh()->status);
    }

    public function test_settle_links_form_despite_amount_mismatch(): void
    {
        // Form asks for 40k; the gateway confirms 50k. Settlement uses the gateway
        // figure and still settles the form.
        $form = $this->makeForm(['amount' => 40_000]);

        $request = $this->pushAndSettle(['reference' => 'PETRA-2026-000001']);

        $donation = Donation::findOrFail($request->donation_id);
        $this->assertSame($form->id, $donation->donation_form_id);
        $this->assertSame(50000.0, (float) $donation->amount);
        $this->assertSame(DonationFormStatus::Matched, $form->fresh()->status);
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
