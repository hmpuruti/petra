<?php

namespace Tests\Feature;

use App\Enum\CampaignStatus;
use App\Enum\DonationStatus;
use App\Enum\RecognitionPreference;
use App\Enum\Role;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The public transparency landing page. World-readable, so the assertions here
 * are as much about what must NOT leave the server (donor contacts, references,
 * gateway ids, unpublished donors) as about the figures themselves.
 */
class TransparencyPageTest extends TestCase
{
    use RefreshDatabase;

    protected function donor(RecognitionPreference $preference, bool $consent, string $name): Donor
    {
        return Donor::factory()->create([
            'name' => $name,
            'recognition_preference' => $preference->value,
            'consent_public_recognition' => $consent,
        ]);
    }

    public function test_guest_can_view_the_page_with_all_sections(): void
    {
        Donation::factory()->count(3)->create();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Transparency')
                ->has('stats.year_total')
                ->has('stats.all_time_total')
                ->has('stats.gift_count')
                ->has('stats.supporter_count')
                ->has('monthly', 12)
                ->has('funds')
                ->has('channels')
                ->has('campaigns')
                ->has('gifts')
                ->has('giving.give_url')
                ->where('giving.bank_account', config('petra.public_giving.bank_account')));
    }

    public function test_authenticated_user_can_view_the_page_too(): void
    {
        $user = User::factory()->create([
            'role' => Role::FinanceOfficer,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)->get('/')->assertOk();
    }

    public function test_totals_count_only_effective_donations(): void
    {
        Donation::factory()->create(['amount' => 100_000, 'paid_at' => now()->toDateString()]);
        Donation::factory()->pending()->create(['amount' => 900_000, 'paid_at' => now()->toDateString()]);
        Donation::factory()->create([
            'amount' => 500_000,
            'status' => DonationStatus::Voided->value,
            'paid_at' => now()->toDateString(),
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.all_time_total', 100_000)
                ->where('stats.gift_count', 1));
    }

    public function test_new_donation_immediately_refreshes_cached_public_figures(): void
    {
        Donation::factory()->create([
            'amount' => 100_000,
            'paid_at' => now()->toDateString(),
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.all_time_total', 100_000)
                ->has('gifts', 1));

        // Mobile-money settlement creates the effective donation after the
        // public snapshot may already have been cached.
        Donation::factory()->create([
            'amount' => 250_000,
            'paid_at' => now()->toDateString(),
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.all_time_total', 350_000)
                ->has('gifts', 2));
    }

    public function test_donor_named_only_with_show_name_and_consent(): void
    {
        Donation::factory()->create([
            'donor_id' => $this->donor(RecognitionPreference::ShowName, true, 'Amina Hassan')->id,
            'paid_at' => now()->toDateString(),
        ]);
        Donation::factory()->create([
            'donor_id' => $this->donor(RecognitionPreference::ShowName, false, 'Baraka Juma')->id,
            'paid_at' => now()->toDateString(),
        ]);
        Donation::factory()->create([
            'donor_id' => $this->donor(RecognitionPreference::Anonymous, true, 'Neema Mushi')->id,
            'paid_at' => now()->toDateString(),
        ]);
        Donation::factory()->create(['donor_id' => null, 'paid_at' => now()->toDateString()]);

        // Same paid_at, so the register orders by id desc: the null-donor gift
        // first, Amina's (the only named row) last.
        $anonymous = __('transparency.anonymous');

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('gifts', 4)
                ->where('gifts.0.donor', $anonymous)
                ->where('gifts.1.donor', $anonymous)
                ->where('gifts.2.donor', $anonymous)
                ->where('gifts.3.donor', 'Amina Hassan'));
    }

    public function test_do_not_publish_donor_is_counted_but_never_itemised(): void
    {
        Donation::factory()->create([
            'amount' => 250_000,
            'donor_id' => $this->donor(RecognitionPreference::DoNotPublish, true, 'Private Giver')->id,
            'paid_at' => now()->toDateString(),
        ]);
        Donation::factory()->create([
            'amount' => 100_000,
            'donor_id' => $this->donor(RecognitionPreference::ShowName, true, 'Amina Hassan')->id,
            'paid_at' => now()->toDateString(),
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.all_time_total', 350_000)
                ->has('gifts', 1)
                ->where('gifts.0.donor', 'Amina Hassan'));
    }

    public function test_only_public_active_or_completed_campaigns_are_listed(): void
    {
        Campaign::factory()->create([
            'title' => 'Public Appeal',
            'is_public' => true,
            'status' => CampaignStatus::Active->value,
        ]);
        Campaign::factory()->create([
            'title' => 'Internal Drive',
            'is_public' => false,
            'status' => CampaignStatus::Active->value,
        ]);
        Campaign::factory()->create([
            'title' => 'Public Draft',
            'is_public' => true,
            'status' => CampaignStatus::Draft->value,
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('campaigns', 1)
                ->where('campaigns.0.title', 'Public Appeal'));
    }

    public function test_register_is_limited_to_the_latest_sixty_donations_from_the_past_year(): void
    {
        Donation::factory()->create([
            'donor_id' => null,
            'paid_at' => now()->subYear()->subDay()->toDateString(),
        ]);
        Donation::factory()->count(65)->create([
            'donor_id' => null,
            'paid_at' => now()->toDateString(),
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('gifts', 60)
                ->where('gifts.0.date', now()->toDateString())
                ->where('gifts.59.date', now()->toDateString()));
    }

    public function test_sensitive_fields_never_reach_the_response(): void
    {
        $donor = Donor::factory()->create([
            'name' => 'Amina Hassan',
            'recognition_preference' => RecognitionPreference::ShowName->value,
            'consent_public_recognition' => true,
            'primary_phone' => '255700111222',
            'email' => 'amina@example.test',
        ]);

        Donation::factory()->create([
            'donor_id' => $donor->id,
            'donation_code' => 'PETRA-DN-424242',
            'reference' => 'PETRA-REF-SECRET',
            'external_txn_id' => 'MPESA-TXN-XYZ99',
            'paid_at' => now()->toDateString(),
        ]);

        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Amina Hassan', $content);
        $this->assertStringNotContainsString('255700111222', $content);
        $this->assertStringNotContainsString('amina@example.test', $content);
        $this->assertStringNotContainsString('PETRA-DN-424242', $content);
        $this->assertStringNotContainsString('PETRA-REF-SECRET', $content);
        $this->assertStringNotContainsString('MPESA-TXN-XYZ99', $content);
        $this->assertStringNotContainsString($donor->donor_code, $content);
    }
}
