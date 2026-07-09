<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\InKindCategory;
use App\Enum\InKindStatus;
use App\Enum\ItemCondition;
use App\Enum\Role;
use App\Models\Campaign;
use App\Models\Donor;
use App\Models\InKindDonation;
use App\Models\User;
use App\Services\InKindService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InKindDonationTest extends TestCase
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

    public function test_store_creates_gift_with_code_and_status_from_receipt_date(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $donor = Donor::factory()->create();

        $this->actingAs($finance)
            ->post(route('in-kind.store'), [
                'donor_id' => $donor->id,
                'category' => InKindCategory::Food->value,
                'item_name' => 'Rice',
                'quantity' => 100,
                'unit' => 'kg',
                'condition' => ItemCondition::Good->value,
                'estimated_value' => 250_000,
                'date_promised' => now()->toDateString(),
            ])
            ->assertRedirect();

        $gift = InKindDonation::first();
        $this->assertMatchesRegularExpression('/^PETRA-IK-\d{6}$/', $gift->code);
        $this->assertSame(InKindStatus::Pledged, $gift->status);
    }

    public function test_receive_then_value_approval_posts_to_ledger(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $director = $this->user(Role::ExecutiveDirector);
        $donor = Donor::factory()->create();
        $campaign = Campaign::factory()->create();

        $gift = app(InKindService::class)->record([
            'donor_id' => $donor->id,
            'category' => InKindCategory::Beds->value,
            'item_name' => 'Mattresses',
            'quantity' => 10,
            'estimated_value' => 800_000,
            'campaign_id' => $campaign->id,
        ], $finance);

        // Value approval before receiving is rejected.
        $this->actingAs($director)->post(route('in-kind.approve-value', $gift));
        $this->assertSame(InKindStatus::Pledged, $gift->fresh()->status);

        // Receive the goods.
        $this->actingAs($finance)
            ->post(route('in-kind.receive', $gift), [
                'date_received' => now()->toDateString(),
                'condition' => ItemCondition::New->value,
                'storage_location' => 'Store room',
            ])
            ->assertRedirect();
        $this->assertSame(InKindStatus::Received, $gift->fresh()->status);

        // The recorder cannot approve their own valuation.
        $this->actingAs($finance)->post(route('in-kind.approve-value', $gift))->assertForbidden();

        // Director approves -> ledger donation created + campaign rollup.
        $this->actingAs($director)
            ->post(route('in-kind.approve-value', $gift))
            ->assertRedirect();

        $gift->refresh();
        $this->assertSame(InKindStatus::Valued, $gift->status);
        $this->assertSame($director->id, $gift->value_approved_by);
        $this->assertNotNull($gift->donation_id);

        $donation = $gift->donation;
        $this->assertSame(DonationChannel::InKind, $donation->channel);
        $this->assertSame(DonationStatus::Posted, $donation->status);
        $this->assertEquals(800_000, (float) $donation->amount);
        $this->assertSame($gift->code, $donation->reference);
        $this->assertEquals(800_000, (float) $campaign->fresh()->total_received);
    }

    public function test_recorder_with_both_capabilities_still_cannot_self_approve(): void
    {
        // Non-super SystemAdmin-role user holds record + approve capabilities.
        $admin = $this->user(Role::SystemAdmin);
        $gift = app(InKindService::class)->record([
            'category' => InKindCategory::Food->value,
            'item_name' => 'Beans',
            'quantity' => 50,
            'estimated_value' => 100_000,
            'date_received' => now()->toDateString(),
        ], $admin);

        $this->assertSame(InKindStatus::Received, $gift->status);

        $this->actingAs($admin)->post(route('in-kind.approve-value', $gift));
        $this->assertSame(InKindStatus::Received, $gift->fresh()->status); // blocked

        $other = $this->user(Role::ExecutiveDirector);
        $this->actingAs($other)->post(route('in-kind.approve-value', $gift));
        $this->assertSame(InKindStatus::Valued, $gift->fresh()->status);
    }

    public function test_dispose_requires_valued_status_and_note(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $director = $this->user(Role::ExecutiveDirector);

        $gift = app(InKindService::class)->record([
            'category' => InKindCategory::Food->value,
            'item_name' => 'Flour',
            'quantity' => 20,
            'estimated_value' => 60_000,
            'date_received' => now()->toDateString(),
        ], $finance);

        // Cannot dispose before valuation.
        $this->actingAs($finance)->post(route('in-kind.dispose', $gift), ['note' => 'used']);
        $this->assertSame(InKindStatus::Received, $gift->fresh()->status);

        $this->actingAs($director)->post(route('in-kind.approve-value', $gift));

        // Note is required.
        $this->actingAs($finance)
            ->post(route('in-kind.dispose', $gift), [])
            ->assertSessionHasErrors('note');

        $this->actingAs($finance)
            ->post(route('in-kind.dispose', $gift), ['note' => 'Consumed in residents’ kitchen'])
            ->assertRedirect();

        $gift->refresh();
        $this->assertSame(InKindStatus::Disposed, $gift->status);
        $this->assertNotNull($gift->disposed_at);
    }

    public function test_capability_gates(): void
    {
        // Fundraising cannot record in-kind gifts.
        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->get(route('in-kind.create'))
            ->assertForbidden();

        // Auditor reads the register but cannot act.
        $gift = InKindDonation::create([
            'code' => 'PETRA-IK-999999',
            'category' => InKindCategory::Food->value,
            'item_name' => 'Sugar',
            'quantity' => 5,
            'estimated_value' => 10_000,
            'status' => InKindStatus::Pledged->value,
        ]);

        $this->actingAs($this->user(Role::BoardAuditor))
            ->get(route('in-kind.index'))
            ->assertOk();

        $this->actingAs($this->user(Role::BoardAuditor))
            ->post(route('in-kind.receive', $gift))
            ->assertForbidden();
    }
}
