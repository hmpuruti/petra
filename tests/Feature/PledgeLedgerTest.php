<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\PledgeStatus;
use App\Enum\PledgeType;
use App\Enum\Role;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use App\Services\DonationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PledgeLedgerTest extends TestCase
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

    public function test_pledge_created_with_ref_and_exact_schedule(): void
    {
        $donor = Donor::factory()->create();

        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->post(route('pledges.store'), [
                'donor_id' => $donor->id,
                'type' => PledgeType::Installment->value,
                'status' => PledgeStatus::Confirmed->value,
                'amount' => 100000.01, // awkward amount -> rounding folded into last row
                'pledged_date' => now()->toDateString(),
                'expected_date' => now()->addMonths(3)->toDateString(),
                'installments' => 3,
                'frequency' => 'monthly',
                'first_due_date' => now()->addWeek()->toDateString(),
            ])
            ->assertRedirect();

        $pledge = Pledge::first();
        $this->assertMatchesRegularExpression('/^PETRA-PL-\d{6}$/', $pledge->pledge_ref);
        $this->assertCount(3, $pledge->schedules);
        $this->assertEquals(100000.01, (float) $pledge->schedules->sum('amount'));
    }

    public function test_below_threshold_donation_posts_and_updates_pledge(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $pledge = Pledge::factory()->create(['amount' => 500_000, 'balance' => 500_000]);

        $this->actingAs($finance)
            ->post(route('donations.store'), [
                'donor_id' => $pledge->donor_id,
                'pledge_id' => $pledge->id,
                'amount' => 200_000,
                'channel' => DonationChannel::Mpesa->value,
                'paid_at' => now()->toDateString(),
            ])
            ->assertRedirect();

        $donation = Donation::first();
        $this->assertSame(DonationStatus::Posted, $donation->status);
        $this->assertMatchesRegularExpression('/^PETRA-DN-\d{6}$/', $donation->donation_code);

        $pledge->refresh();
        $this->assertEquals(200_000, (float) $pledge->amount_paid);
        $this->assertEquals(300_000, (float) $pledge->balance);
        $this->assertSame(PledgeStatus::PartiallyPaid, $pledge->status);
    }

    public function test_threshold_donation_lands_pending_and_needs_second_officer(): void
    {
        $finance = $this->user(Role::FinanceOfficer);

        $this->actingAs($finance)->post(route('donations.store'), [
            'amount' => 1_500_000,
            'channel' => DonationChannel::CrdbBank->value,
        ])->assertRedirect();

        $donation = Donation::first();
        $this->assertSame(DonationStatus::Pending, $donation->status);

        // Finance (the maker) lacks CAP_APPROVE_DONATIONS -> 403 at the route.
        $this->actingAs($finance)
            ->post(route('donations.approve', $donation))
            ->assertForbidden();

        // Executive Director approves -> posted with approver stamped.
        $director = $this->user(Role::ExecutiveDirector);
        $this->actingAs($director)
            ->post(route('donations.approve', $donation))
            ->assertRedirect();

        $donation->refresh();
        $this->assertSame(DonationStatus::Posted, $donation->status);
        $this->assertSame($director->id, $donation->approved_by);
    }

    public function test_checker_cannot_approve_own_entry(): void
    {
        // A (non-super) SystemAdmin-role user holds both record + approve caps —
        // the self-approval guard must still block them on their own entry.
        $admin = $this->user(Role::SystemAdmin);

        $this->actingAs($admin)->post(route('donations.store'), [
            'amount' => 2_000_000,
            'channel' => DonationChannel::Cash->value,
        ])->assertRedirect();

        $donation = Donation::first();
        $this->assertSame(DonationStatus::Pending, $donation->status);

        $this->actingAs($admin)->post(route('donations.approve', $donation));
        $this->assertSame(DonationStatus::Pending, $donation->fresh()->status);

        // A different approver may post it.
        $other = $this->user(Role::ExecutiveDirector);
        $this->actingAs($other)->post(route('donations.approve', $donation));
        $this->assertSame(DonationStatus::Posted, $donation->fresh()->status);
    }

    public function test_void_reverses_pledge_totals_and_keeps_record(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $director = $this->user(Role::ExecutiveDirector);
        $pledge = Pledge::factory()->create(['amount' => 500_000, 'balance' => 500_000]);

        $donation = app(DonationService::class)->record([
            'donor_id' => $pledge->donor_id,
            'pledge_id' => $pledge->id,
            'amount' => 500_000,
            'currency' => 'TZS',
            'channel' => DonationChannel::Mpesa->value,
        ], $finance);

        $this->assertSame(PledgeStatus::FullyPaid, $pledge->fresh()->status);

        $this->actingAs($director)
            ->post(route('donations.void', $donation), ['reason' => 'Recorded twice in error'])
            ->assertRedirect();

        $donation->refresh();
        $this->assertSame(DonationStatus::Voided, $donation->status);
        $this->assertSame('Recorded twice in error', $donation->void_reason);
        $this->assertNotNull($donation->voided_at);

        $pledge->refresh();
        $this->assertEquals(0, (float) $pledge->amount_paid);
        $this->assertEquals(500_000, (float) $pledge->balance);

        // Never deleted — the row is still in the ledger.
        $this->assertDatabaseHas('donations', ['id' => $donation->id]);
    }

    public function test_capability_gates_on_ledger_routes(): void
    {
        // Board/Auditor: read-only — cannot open the record form.
        $this->actingAs($this->user(Role::BoardAuditor))
            ->get(route('donations.create'))
            ->assertForbidden();

        // Fundraising cannot record donations either.
        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->get(route('donations.create'))
            ->assertForbidden();

        // Finance cannot void.
        $donation = Donation::factory()->create();
        $this->actingAs($this->user(Role::FinanceOfficer))
            ->post(route('donations.void', $donation), ['reason' => 'x'])
            ->assertForbidden();

        // Everyone with view can read the ledger.
        $this->actingAs($this->user(Role::BoardAuditor))
            ->get(route('donations.index'))
            ->assertOk();
    }

    public function test_aging_report_buckets_outstanding_balances(): void
    {
        Pledge::factory()->overdueBy(10)->create(['amount' => 100_000, 'balance' => 100_000]);
        Pledge::factory()->overdueBy(45)->create(['amount' => 200_000, 'balance' => 200_000]);
        Pledge::factory()->overdueBy(75)->create(['amount' => 300_000, 'balance' => 300_000]);
        Pledge::factory()->overdueBy(120)->create(['amount' => 400_000, 'balance' => 400_000]);

        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->get(route('pledges.aging'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pledges/Aging')
                ->where('buckets.b0_30', 100000)
                ->where('buckets.b31_60', 200000)
                ->where('buckets.b61_90', 300000)
                ->where('buckets.b90_plus', 400000)
                ->where('total', 1000000));
    }
}
