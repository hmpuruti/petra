<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\RecognitionPreference;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Event;
use App\Services\ReferenceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventLiveTest extends TestCase
{
    use RefreshDatabase;

    protected function makeEvent(): Event
    {
        return Event::create([
            'code' => sprintf('PETRA-EV-%04d', app(ReferenceGenerator::class)->nextNumber('PETRA-EV', null)),
            'name' => 'Charity Gala Dinner',
            'event_date' => now()->addWeek()->toDateString(),
            'target_amount' => 1_000_000,
        ]);
    }

    public function test_signed_url_opens_the_live_page_publicly(): void
    {
        $event = $this->makeEvent();
        $url = URL::signedRoute('events.live', $event);

        // No authentication — this is a public projector view.
        $this->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Events/Live')
                ->where('event.name', 'Charity Gala Dinner')
                ->has('feed'));
    }

    public function test_unsigned_url_is_rejected(): void
    {
        $event = $this->makeEvent();

        $this->get(route('events.live', $event))->assertForbidden();

        // A tampered signature is also rejected.
        $this->get(URL::signedRoute('events.live', $event).'x')->assertForbidden();
    }

    public function test_expired_live_link_is_rejected(): void
    {
        $event = $this->makeEvent();

        $url = URL::temporarySignedRoute(
            'events.live',
            now()->addDays(config('petra.live_link_ttl_days')),
            $event,
        );

        $this->get($url)->assertOk();

        // Past the TTL the temporary signature no longer validates.
        $this->travel(config('petra.live_link_ttl_days') + 1)->days();
        $this->get($url)->assertForbidden();
    }

    public function test_aggregates_only_count_effective_donations(): void
    {
        $event = $this->makeEvent();

        Donation::factory()->create(['event_id' => $event->id, 'amount' => 400_000, 'status' => DonationStatus::Posted->value]);
        Donation::factory()->create(['event_id' => $event->id, 'amount' => 100_000, 'status' => DonationStatus::Receipted->value]);
        // Pending gift must not count towards the received total or gift count.
        Donation::factory()->pending()->create(['event_id' => $event->id, 'amount' => 999_000]);

        $this->get(URL::signedRoute('events.live', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.received', 500000)
                ->where('event.gifts_count', 2)
                ->where('event.progress', 50)
                ->has('feed', 2));
    }

    public function test_feed_respects_donor_anonymity(): void
    {
        $event = $this->makeEvent();

        $named = Donor::factory()->create([
            'name' => 'Grace Mwangi',
            'recognition_preference' => RecognitionPreference::ShowName->value,
            'consent_public_recognition' => true,
        ]);
        $anonymous = Donor::factory()->create([
            'name' => 'Private Benefactor',
            'recognition_preference' => RecognitionPreference::Anonymous->value,
            'consent_public_recognition' => true,
        ]);

        Donation::factory()->create([
            'event_id' => $event->id,
            'donor_id' => $named->id,
            'amount' => 250_000,
            'status' => DonationStatus::Posted->value,
            'channel' => DonationChannel::Mpesa->value,
        ]);
        Donation::factory()->create([
            'event_id' => $event->id,
            'donor_id' => $anonymous->id,
            'amount' => 250_000,
            'status' => DonationStatus::Posted->value,
            'channel' => DonationChannel::Mpesa->value,
        ]);

        $response = $this->get(URL::signedRoute('events.live', $event))->assertOk();

        $names = collect($response->viewData('page')['props']['feed'])->pluck('name');

        $this->assertTrue($names->contains('Grace Mwangi'));
        $this->assertFalse($names->contains('Private Benefactor'));
        $this->assertTrue($names->contains('Well-wisher'));

        // No contact details or donor codes leak into public props.
        $encoded = json_encode($response->viewData('page')['props']);
        $this->assertStringNotContainsString($anonymous->primary_phone, $encoded);
        $this->assertStringNotContainsString($named->donor_code, $encoded);
    }
}
