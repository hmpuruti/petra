<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\DonorType;
use App\Enum\PledgeStatus;
use App\Enum\PledgeType;
use App\Enum\Role;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DonationDonorPickerTest extends TestCase
{
    use RefreshDatabase;

    protected function user(Role $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_super_admin' => false,
            'email_verified_at' => now(),
        ]);
    }

    public function test_donation_create_page_exposes_bank_account_in_donor_options(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        Donor::factory()->create([
            'name' => 'Zawadi Kimaro',
            'bank_account' => 'TZ8940000000000000000999',
        ]);

        $this->actingAs($finance)
            ->get(route('donations.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Donations/Create')
                ->where('options.donors.0.bank_account', 'TZ8940000000000000000999'));
    }

    public function test_donation_with_donor_name_creates_the_donor_and_the_donation(): void
    {
        $finance = $this->user(Role::FinanceOfficer);

        $this->actingAs($finance)
            ->post(route('donations.store'), [
                'donor_name' => 'Amina Juma',
                'amount' => 250_000,
                'channel' => DonationChannel::Mpesa->value,
                'paid_at' => now()->toDateString(),
            ])
            ->assertRedirect();

        $donor = Donor::where('name', 'Amina Juma')->first();
        $this->assertNotNull($donor);
        $this->assertSame(DonorType::Individual, $donor->type);
        $this->assertMatchesRegularExpression('/^PETRA-D-\d{6}$/', $donor->donor_code);
        $this->assertSame($finance->id, $donor->created_by);

        $donation = Donation::first();
        $this->assertNotNull($donation);
        $this->assertSame($donor->id, $donation->donor_id);
    }

    public function test_donation_with_donor_name_reuses_an_exact_name_match(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $existing = Donor::factory()->create(['name' => 'Kito Mushi']);

        $this->actingAs($finance)
            ->post(route('donations.store'), [
                'donor_name' => 'Kito Mushi',
                'amount' => 120_000,
                'channel' => DonationChannel::Cash->value,
            ])
            ->assertRedirect();

        $this->assertSame(1, Donor::where('name', 'Kito Mushi')->count());
        $this->assertSame($existing->id, Donation::first()->donor_id);
    }

    public function test_blank_reference_auto_generates_a_payment_reference(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $donor = Donor::factory()->create();

        $this->actingAs($finance)
            ->post(route('donations.store'), [
                'donor_id' => $donor->id,
                'amount' => 300_000,
                'channel' => DonationChannel::CrdbBank->value,
                'reference' => '',
            ])
            ->assertRedirect();

        $donation = Donation::first();
        $this->assertMatchesRegularExpression('/^PETRA-PAY-\d{4}-\d{6}$/', $donation->reference);
    }

    public function test_supplied_reference_is_kept_verbatim(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $donor = Donor::factory()->create();

        $this->actingAs($finance)
            ->post(route('donations.store'), [
                'donor_id' => $donor->id,
                'amount' => 300_000,
                'channel' => DonationChannel::Mpesa->value,
                'reference' => 'DONOR-QUOTED-42',
            ])
            ->assertRedirect();

        $this->assertSame('DONOR-QUOTED-42', Donation::first()->reference);
    }

    public function test_pledge_with_donor_name_creates_the_donor_and_the_pledge(): void
    {
        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->post(route('pledges.store'), [
                'donor_name' => 'Neema Salehe',
                'type' => PledgeType::OneTime->value,
                'status' => PledgeStatus::Confirmed->value,
                'amount' => 500_000,
                'pledged_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $donor = Donor::where('name', 'Neema Salehe')->first();
        $this->assertNotNull($donor);
        $this->assertSame(DonorType::Individual, $donor->type);
        $this->assertMatchesRegularExpression('/^PETRA-D-\d{6}$/', $donor->donor_code);

        $pledge = Pledge::first();
        $this->assertNotNull($pledge);
        $this->assertSame($donor->id, $pledge->donor_id);
    }
}
