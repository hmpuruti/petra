<?php

namespace Database\Seeders;

use App\Enum\InKindCategory;
use App\Enum\ItemCondition;
use App\Models\Campaign;
use App\Models\Donor;
use App\Models\InKindDonation;
use App\Models\Project;
use App\Models\User;
use App\Services\InKindService;
use Illuminate\Database\Seeder;

/**
 * Additive in-kind demo data covering the whole lifecycle: one promised gift,
 * one received awaiting valuation (maker-checker demo), and one valued gift
 * already posted to the ledger.
 */
class InKindSeeder extends Seeder
{
    public function run(): void
    {
        if (InKindDonation::count() > 0) {
            return;
        }

        $dataEntry = User::where('email', 'dataentry@petraelderlycentre.or.tz')->first() ?? User::first();
        $director = User::where('email', 'director@petraelderlycentre.or.tz')->first() ?? User::first();
        $donors = Donor::orderBy('id')->limit(3)->get();
        $construction = Campaign::where('title', 'like', '%Caretaker%')->first();
        $project = Project::first();
        $service = app(InKindService::class);

        if ($donors->count() < 3) {
            return;
        }

        // 1) Promised, not yet delivered.
        $service->record([
            'donor_id' => $donors[0]->id,
            'category' => InKindCategory::BuildingMaterials->value,
            'item_name' => 'Cement bags',
            'description' => '50 bags of Twiga cement for the caretaker houses.',
            'quantity' => 50,
            'unit' => 'bags',
            'condition' => ItemCondition::New->value,
            'estimated_value' => 1_100_000,
            'date_promised' => now()->addWeek()->toDateString(),
            'campaign_id' => $construction?->id,
            'fund_id' => $construction?->fund_id,
            'project_id' => $project?->id,
        ], $dataEntry);

        // 2) Received, awaiting value approval (maker-checker demo).
        $service->record([
            'donor_id' => $donors[1]->id,
            'category' => InKindCategory::Food->value,
            'item_name' => 'Maize flour',
            'description' => 'Monthly food support for the residents’ kitchen.',
            'quantity' => 200,
            'unit' => 'kg',
            'condition' => ItemCondition::Good->value,
            'estimated_value' => 360_000,
            'date_promised' => now()->subWeek()->toDateString(),
            'date_received' => now()->subDays(2)->toDateString(),
            'storage_location' => 'Kitchen store',
        ], $dataEntry);

        // 3) Received + valued -> already on the ledger.
        $valued = $service->record([
            'donor_id' => $donors[2]->id,
            'category' => InKindCategory::Beds->value,
            'item_name' => 'Hospital beds',
            'description' => 'Four adjustable beds with mattresses for the care wing.',
            'quantity' => 4,
            'unit' => 'pieces',
            'condition' => ItemCondition::Good->value,
            'estimated_value' => 2_400_000,
            'date_promised' => now()->subMonth()->toDateString(),
            'date_received' => now()->subWeeks(2)->toDateString(),
            'storage_location' => 'Care wing',
        ], $dataEntry);

        $service->approveValue($valued, $director);
    }
}
