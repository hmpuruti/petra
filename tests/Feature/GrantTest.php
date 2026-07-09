<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\GrantMilestoneType;
use App\Enum\GrantStatus;
use App\Enum\Role;
use App\Models\Donation;
use App\Models\Grant;
use App\Models\User;
use App\Services\GrantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrantTest extends TestCase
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

    public function test_store_creates_grant_with_code(): void
    {
        $pm = $this->user(Role::ProjectManager);

        $this->actingAs($pm)
            ->post(route('grants.store'), [
                'title' => 'Water Harvesting',
                'funder_name' => 'Rain Foundation',
                'amount_requested' => 4_000_000,
            ])
            ->assertRedirect();

        $grant = Grant::first();
        $this->assertMatchesRegularExpression('/^PETRA-GR-\d{6}$/', $grant->code);
        $this->assertSame(GrantStatus::Identified, $grant->status);
    }

    public function test_status_transitions_follow_pipeline(): void
    {
        $pm = $this->user(Role::ProjectManager);
        $grant = app(GrantService::class)->record([
            'title' => 'Test', 'funder_name' => 'F', 'amount_requested' => 1,
            'status' => GrantStatus::Submitted->value,
        ], $pm);

        // Submitted cannot jump to Active.
        $this->actingAs($pm)->post(route('grants.status', $grant), ['status' => GrantStatus::Active->value]);
        $this->assertSame(GrantStatus::Submitted, $grant->fresh()->status);

        // Submitted -> Approved -> Active is allowed.
        $this->actingAs($pm)->post(route('grants.status', $grant), ['status' => GrantStatus::Approved->value]);
        $this->assertSame(GrantStatus::Approved, $grant->fresh()->status);

        $this->actingAs($pm)->post(route('grants.status', $grant), ['status' => GrantStatus::Active->value]);
        $this->assertSame(GrantStatus::Active, $grant->fresh()->status);
    }

    public function test_disbursement_milestone_posts_grant_income_with_threshold(): void
    {
        $pm = $this->user(Role::ProjectManager);
        $finance = $this->user(Role::FinanceOfficer);

        $grant = app(GrantService::class)->record([
            'title' => 'Capacity', 'funder_name' => 'TCF', 'amount_requested' => 10_000_000,
            'status' => GrantStatus::Active->value,
        ], $pm);

        // Small disbursement -> posts directly.
        $small = $grant->milestones()->create([
            'type' => GrantMilestoneType::Disbursement->value,
            'title' => 'Small tranche',
            'due_date' => now()->toDateString(),
            'amount' => 500_000,
        ]);

        $this->actingAs($finance)
            ->post(route('grants.milestones.complete', $small))
            ->assertRedirect();

        $small->refresh();
        $this->assertNotNull($small->completed_at);
        $donation = Donation::find($small->donation_id);
        $this->assertSame(DonationChannel::Grant, $donation->channel);
        $this->assertSame(DonationStatus::Posted, $donation->status);
        $this->assertTrue($donation->is_restricted);

        // Large disbursement -> lands Pending (maker-checker threshold).
        $large = $grant->milestones()->create([
            'type' => GrantMilestoneType::Disbursement->value,
            'title' => 'Big tranche',
            'due_date' => now()->toDateString(),
            'amount' => 5_000_000,
        ]);

        $this->actingAs($finance)->post(route('grants.milestones.complete', $large));
        $this->assertSame(DonationStatus::Pending, Donation::find($large->fresh()->donation_id)->status);

        // Disbursement without an amount is rejected.
        $empty = $grant->milestones()->create([
            'type' => GrantMilestoneType::Disbursement->value,
            'title' => 'No amount',
            'due_date' => now()->toDateString(),
        ]);
        $this->actingAs($finance)->post(route('grants.milestones.complete', $empty));
        $this->assertNull($empty->fresh()->completed_at);
    }

    public function test_non_disbursement_milestone_completes_without_donation(): void
    {
        $pm = $this->user(Role::ProjectManager);
        $finance = $this->user(Role::FinanceOfficer);

        $grant = app(GrantService::class)->record([
            'title' => 'Reports', 'funder_name' => 'F', 'amount_requested' => 1,
        ], $pm);

        $report = $grant->milestones()->create([
            'type' => GrantMilestoneType::NarrativeReport->value,
            'title' => 'Mid-term report',
            'due_date' => now()->toDateString(),
        ]);

        $this->actingAs($finance)->post(route('grants.milestones.complete', $report));

        $report->refresh();
        $this->assertNotNull($report->completed_at);
        $this->assertNull($report->donation_id);
    }

    public function test_capability_gates(): void
    {
        // Fundraising cannot create grants (rides on manage_campaigns).
        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->get(route('grants.create'))
            ->assertForbidden();

        // Auditor reads the pipeline.
        $this->actingAs($this->user(Role::BoardAuditor))
            ->get(route('grants.index'))
            ->assertOk();

        // PM cannot complete disbursements (money entry needs record_donations).
        $pm = $this->user(Role::ProjectManager);
        $grant = app(GrantService::class)->record([
            'title' => 'X', 'funder_name' => 'F', 'amount_requested' => 1,
        ], $pm);
        $m = $grant->milestones()->create([
            'type' => GrantMilestoneType::Disbursement->value,
            'title' => 'T1',
            'due_date' => now()->toDateString(),
            'amount' => 100_000,
        ]);

        $this->actingAs($pm)
            ->post(route('grants.milestones.complete', $m))
            ->assertForbidden();
    }
}
