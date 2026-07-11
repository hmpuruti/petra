<?php

namespace Database\Seeders;

use App\Enum\CampaignStatus;
use App\Enum\CampaignType;
use App\Enum\FundType;
use App\Enum\ProjectMilestone;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Fund;
use App\Models\Project;
use App\Models\User;
use App\Services\ReceiptService;
use Illuminate\Database\Seeder;

/**
 * Additive Sprint 3 demo data: the spec's fund classes, campaigns per project
 * area, construction projects with milestones, ledger allocations and a first
 * issued receipt. Safe to run on top of existing data.
 */
class CampaignSeeder extends Seeder
{
    public function run(): void
    {
        if (Fund::count() > 0) {
            return; // already seeded
        }

        $admin = User::where('email', 'admin@petraelderlycentre.or.tz')->first() ?? User::first();
        $finance = User::where('email', 'finance@petraelderlycentre.or.tz')->first() ?? $admin;
        $pm = User::where('email', 'projects@petraelderlycentre.or.tz')->first() ?? $admin;

        // 1) Funds (spec 5H).
        $funds = collect([
            ['GEN', 'General Fund', FundType::Unrestricted, 'Unrestricted support of centre operations'],
            ['CON', 'Construction Fund', FundType::Restricted, 'Restricted to building projects'],
            ['MED', 'Healthcare Fund', FundType::Restricted, 'Restricted to resident medical care'],
            ['INK', 'In-kind Fund', FundType::InKind, 'Value of goods and services received'],
            ['GRT', 'Grants Fund', FundType::Grant, 'Institutional donor grants'],
        ])->mapWithKeys(fn ($f) => [$f[0] => Fund::create([
            'code' => $f[0],
            'name' => $f[1],
            'type' => $f[2]->value,
            'description' => $f[3],
            'is_active' => true,
        ])]);

        // 2) Campaigns across Petra's project areas.
        $campaigns = [];
        $definitions = [
            ['Caretaker Houses Construction', CampaignType::Construction, 25_000_000, 'CON', true],
            ['Accommodation Block Upgrade', CampaignType::Accommodation, 18_000_000, 'CON', true],
            ['Healthcare for Our Elders', CampaignType::Health, 10_000_000, 'MED', true],
            ['Chapel Completion', CampaignType::Chapel, 8_000_000, 'CON', true],
            ['Organic Farm & Poultry', CampaignType::FarmPoultryHandcraft, 6_000_000, 'GEN', false],
            ['General Support', CampaignType::General, 12_000_000, 'GEN', false],
        ];

        $ref = app(\App\Services\ReferenceGenerator::class);
        foreach ($definitions as $i => [$title, $type, $target, $fundCode, $restricted]) {
            $campaigns[$i] = Campaign::create([
                'code' => sprintf('PETRA-CMP-%03d', $ref->nextNumber('PETRA-CMP', null)),
                'title' => $title,
                'type' => $type->value,
                'status' => CampaignStatus::Active->value,
                'target_amount' => $target,
                'currency' => 'TZS',
                'start_date' => now()->subMonths(3)->toDateString(),
                'end_date' => now()->addMonths(9)->toDateString(),
                'is_public' => true,
                'is_restricted' => $restricted,
                'fund_id' => $funds[$fundCode]->id,
                'manager_id' => $pm?->id,
                'created_by' => $admin?->id,
            ]);
        }

        // 3) Construction projects with milestones.
        $projects = [
            ['Caretaker House A', 0, 12_000_000, ProjectMilestone::Roofing],
            ['Caretaker House B', 0, 13_000_000, ProjectMilestone::Foundation],
            ['Accommodation Wing East', 1, 18_000_000, ProjectMilestone::Structure],
            ['Chapel Finishing Works', 3, 8_000_000, ProjectMilestone::Finishing],
        ];
        foreach ($projects as [$name, $campaignIdx, $budget, $milestone]) {
            Project::create([
                'campaign_id' => $campaigns[$campaignIdx]->id,
                'name' => $name,
                'budget' => $budget,
                'milestone' => $milestone->value,
                'manager_id' => $pm?->id,
                'start_date' => now()->subMonths(2)->toDateString(),
                'created_by' => $admin?->id,
            ]);
        }

        // 4) Allocate existing posted donations to campaigns and refresh rollups.
        $posted = Donation::whereIn('status', \App\Enum\DonationStatus::effectiveValues())
            ->orderBy('id')->limit(3)->get();

        foreach ($posted as $i => $donation) {
            $campaign = $campaigns[$i % count($campaigns)];
            $donation->update([
                'campaign_id' => $campaign->id,
                'fund_id' => $campaign->fund_id,
            ]);
        }
        foreach ($campaigns as $campaign) {
            $campaign->recalculateTotals();
        }

        // 5) Issue a first receipt so the register has an entry.
        $receiptable = $posted->first();
        if ($receiptable && $finance) {
            app(ReceiptService::class)->issue($receiptable->fresh(), $finance);
        }
    }
}
