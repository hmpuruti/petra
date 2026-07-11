<?php

namespace Database\Seeders;

use App\Enum\DonorType;
use App\Enum\GrantMilestoneType;
use App\Enum\GrantStatus;
use App\Models\Campaign;
use App\Models\Donor;
use App\Models\Fund;
use App\Models\Grant;
use App\Models\User;
use App\Services\GrantService;
use Illuminate\Database\Seeder;

/**
 * Additive grant pipeline demo: one active grant with obligations (including
 * a completed disbursement on the ledger), one submitted, one in drafting.
 */
class GrantSeeder extends Seeder
{
    public function run(): void
    {
        if (Grant::count() > 0) {
            return;
        }

        $admin = User::where('email', 'admin@petraelderlycentre.or.tz')->first() ?? User::first();
        $pm = User::where('email', 'projects@petraelderlycentre.or.tz')->first() ?? $admin;
        $finance = User::where('email', 'finance@petraelderlycentre.or.tz')->first() ?? $admin;
        $grantsFund = Fund::where('code', 'GRT')->first();
        $healthCampaign = Campaign::where('title', 'like', '%Healthcare%')->first();
        $funder = Donor::where('type', DonorType::Foundation->value)->first();
        $service = app(GrantService::class);

        // 1) Active grant with reporting deadlines + disbursement schedule.
        $active = $service->record([
            'title' => 'Elder Care Capacity Building',
            'funder_name' => 'Tanzania Community Foundation',
            'donor_id' => $funder?->id,
            'status' => GrantStatus::Active->value,
            'amount_requested' => 20_000_000,
            'amount_awarded' => 15_000_000,
            'fund_id' => $grantsFund?->id,
            'campaign_id' => $healthCampaign?->id,
            'agreement_signed_at' => now()->subMonths(2)->toDateString(),
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addMonths(10)->toDateString(),
            'purpose' => 'Training caretakers and equipping the health wing.',
            'manager_id' => $pm?->id,
        ], $admin);

        $first = $active->milestones()->create([
            'type' => GrantMilestoneType::Disbursement->value,
            'title' => 'First tranche (40%)',
            'due_date' => now()->subMonth()->toDateString(),
            'amount' => 6_000_000,
        ]);
        $service->completeMilestone($first, $finance);

        $active->milestones()->create([
            'type' => GrantMilestoneType::NarrativeReport->value,
            'title' => 'Mid-term narrative report',
            'due_date' => now()->addMonths(3)->toDateString(),
        ]);
        $active->milestones()->create([
            'type' => GrantMilestoneType::Disbursement->value,
            'title' => 'Second tranche (60%)',
            'due_date' => now()->addMonths(4)->toDateString(),
            'amount' => 9_000_000,
        ]);
        $active->milestones()->create([
            'type' => GrantMilestoneType::FinancialReport->value,
            'title' => 'Final financial report',
            'due_date' => now()->addMonths(10)->toDateString(),
        ]);

        // 2) Submitted, waiting on the funder.
        $service->record([
            'title' => 'Organic Farm Startup',
            'funder_name' => 'AgriDev East Africa',
            'status' => GrantStatus::Submitted->value,
            'amount_requested' => 8_000_000,
            'fund_id' => $grantsFund?->id,
            'submission_deadline' => now()->subWeek()->toDateString(),
            'decision_date' => now()->addMonth()->toDateString(),
            'manager_id' => $pm?->id,
        ], $admin);

        // 3) Early pipeline.
        $service->record([
            'title' => 'Chapel Roofing Support',
            'funder_name' => 'Diocesan Development Office',
            'status' => GrantStatus::Drafting->value,
            'amount_requested' => 5_000_000,
            'submission_deadline' => now()->addWeeks(3)->toDateString(),
            'manager_id' => $pm?->id,
        ], $admin);
    }
}
