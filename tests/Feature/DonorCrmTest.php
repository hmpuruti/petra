<?php

namespace Tests\Feature;

use App\Enum\DonationPurpose;
use App\Enum\DonorStatus;
use App\Enum\DonorType;
use App\Enum\Language;
use App\Enum\RecognitionPreference;
use App\Enum\Role;
use App\Models\DonationForm;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DonorCrmTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create([
            'role' => Role::SystemAdmin,
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);
    }

    protected function auditor(): User
    {
        return User::factory()->create([
            'role' => Role::BoardAuditor,
            'is_super_admin' => false,
            'email_verified_at' => now(),
        ]);
    }

    public function test_donor_index_renders(): void
    {
        Donor::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->get(route('donors.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Donors/Index')->has('donors.data', 3));
    }

    public function test_store_creates_donor_with_petra_code(): void
    {
        $this->actingAs($this->admin())
            ->post(route('donors.store'), [
                'type' => DonorType::Individual->value,
                'status' => DonorStatus::NewLead->value,
                'name' => 'Amina Hassan',
                'primary_phone' => '255713000111',
                'email' => 'amina@example.com',
                'language' => Language::English->value,
                'recognition_preference' => RecognitionPreference::ShowName->value,
                'force' => true,
                'tag_ids' => [],
                'contacts' => [],
            ])
            ->assertRedirect();

        $donor = Donor::firstWhere('name', 'Amina Hassan');
        $this->assertNotNull($donor);
        $this->assertMatchesRegularExpression('/^PETRA-D-\d{6}$/', $donor->donor_code);
    }

    public function test_store_persists_bank_account(): void
    {
        $this->actingAs($this->admin())
            ->post(route('donors.store'), [
                'type' => DonorType::Individual->value,
                'status' => DonorStatus::NewLead->value,
                'name' => 'Baraka Mnyika',
                'bank_account' => 'TZ8940000000000000000123',
                'language' => Language::English->value,
                'recognition_preference' => RecognitionPreference::ShowName->value,
                'force' => true,
                'tag_ids' => [],
                'contacts' => [],
            ])
            ->assertRedirect();

        $donor = Donor::firstWhere('name', 'Baraka Mnyika');
        $this->assertNotNull($donor);
        $this->assertSame('TZ8940000000000000000123', $donor->bank_account);
    }

    public function test_duplicate_detection_blocks_then_allows_force(): void
    {
        Donor::factory()->create(['name' => 'John Doe', 'primary_phone' => '255713000111']);

        $payload = [
            'type' => DonorType::Individual->value,
            'status' => DonorStatus::NewLead->value,
            'name' => 'John Doe',
            'primary_phone' => '255713000111',
            'language' => Language::English->value,
            'recognition_preference' => RecognitionPreference::ShowName->value,
            'tag_ids' => [],
            'contacts' => [],
        ];

        // Without force: bounced back with candidates, no new donor.
        $this->actingAs($this->admin())
            ->post(route('donors.store'), $payload)
            ->assertRedirect();
        $this->assertSame(1, Donor::where('name', 'John Doe')->count());

        // With force: created despite the duplicate.
        $this->actingAs($this->admin())
            ->post(route('donors.store'), [...$payload, 'force' => true])
            ->assertRedirect();
        $this->assertSame(2, Donor::where('name', 'John Doe')->count());
    }

    public function test_store_warns_on_normalized_name_duplicate_then_confirms(): void
    {
        Donor::factory()->create(['name' => 'John Doe']);

        // Same name, different casing and whitespace — a normalised match.
        $payload = [
            'type' => DonorType::Individual->value,
            'status' => DonorStatus::NewLead->value,
            'name' => '  john   DOE ',
            'language' => Language::English->value,
            'recognition_preference' => RecognitionPreference::ShowName->value,
            'tag_ids' => [],
            'contacts' => [],
        ];

        // Bounced back with the existing donor as a candidate, nothing created.
        $this->actingAs($this->admin())
            ->post(route('donors.store'), $payload)
            ->assertRedirect()
            ->assertSessionHas('duplicateCandidates');
        $this->assertSame(1, Donor::count());

        // Confirming the duplicate creates the second record.
        $this->actingAs($this->admin())
            ->post(route('donors.store'), [...$payload, 'confirmed_duplicate' => true])
            ->assertRedirect();
        $this->assertSame(2, Donor::count());
    }

    public function test_store_creates_immediately_for_unique_name(): void
    {
        Donor::factory()->create(['name' => 'John Doe']);

        $this->actingAs($this->admin())
            ->post(route('donors.store'), [
                'type' => DonorType::Individual->value,
                'status' => DonorStatus::NewLead->value,
                'name' => 'Fatuma Said',
                'language' => Language::English->value,
                'recognition_preference' => RecognitionPreference::ShowName->value,
                'tag_ids' => [],
                'contacts' => [],
            ])
            ->assertRedirect()
            ->assertSessionMissing('duplicateCandidates');

        $this->assertNotNull(Donor::firstWhere('name', 'Fatuma Said'));
    }

    public function test_store_detects_phone_duplicate_across_formatting(): void
    {
        Donor::factory()->create(['name' => 'Existing Donor', 'primary_phone' => '+255 744 123 456']);

        // A differently formatted number that shares the last 9 digits.
        $this->actingAs($this->admin())
            ->post(route('donors.store'), [
                'type' => DonorType::Individual->value,
                'status' => DonorStatus::NewLead->value,
                'name' => 'Someone Else',
                'primary_phone' => '0744123456',
                'language' => Language::English->value,
                'recognition_preference' => RecognitionPreference::ShowName->value,
                'tag_ids' => [],
                'contacts' => [],
            ])
            ->assertRedirect()
            ->assertSessionHas('duplicateCandidates');

        $this->assertNull(Donor::firstWhere('name', 'Someone Else'));
    }

    public function test_donation_form_generates_reference(): void
    {
        $this->actingAs($this->admin())
            ->post(route('donation-forms.store'), [
                'donor_name' => 'Grace Mollel',
                'amount' => 50000,
                'currency' => 'TZS',
                'purpose' => DonationPurpose::Construction->value,
                'is_pledge' => false,
                'recognition_preference' => RecognitionPreference::ShowName->value,
                'consent' => true,
            ])
            ->assertRedirect();

        $form = DonationForm::firstWhere('donor_name', 'Grace Mollel');
        $this->assertNotNull($form);
        $this->assertMatchesRegularExpression('/^PETRA-\d{4}-\d{6}$/', $form->reference);
    }

    public function test_capability_gate_blocks_auditor_from_creating_donor(): void
    {
        // Board/Auditor lacks CAP_MANAGE_DONORS.
        $this->actingAs($this->auditor())
            ->get(route('donors.create'))
            ->assertForbidden();

        // But can view the list (CAP_VIEW).
        $this->actingAs($this->auditor())
            ->get(route('donors.index'))
            ->assertOk();
    }

    public function test_archive_soft_deletes_donor(): void
    {
        $donor = Donor::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('donors.destroy', $donor))
            ->assertRedirect(route('donors.index'));

        $this->assertSoftDeleted($donor);
    }
}
