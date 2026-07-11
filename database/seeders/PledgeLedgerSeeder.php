<?php

namespace Database\Seeders;

use App\Enum\DonationChannel;
use App\Enum\PledgeStatus;
use App\Enum\PledgeType;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use App\Services\DonationService;
use App\Services\PledgeService;
use App\Services\ReferenceGenerator;
use Illuminate\Database\Seeder;

/**
 * Additive Sprint 2 demo data: pledges (with schedules), posted donations, a
 * pending over-threshold donation for the maker-checker flow, and overdue
 * pledges for the aging report. Safe to run on top of existing data.
 */
class PledgeLedgerSeeder extends Seeder
{
    public function run(): void
    {
        if (Pledge::count() > 0) {
            return; // already seeded
        }

        $references = app(ReferenceGenerator::class);
        $pledgeService = app(PledgeService::class);
        $donationService = app(DonationService::class);

        $finance = User::where('email', 'finance@petraelderlycentre.or.tz')->first() ?? User::first();
        $fundraiser = User::where('email', 'fundraising@petraelderlycentre.or.tz')->first() ?? User::first();
        $donors = Donor::orderBy('id')->limit(12)->get();

        if ($donors->isEmpty()) {
            return;
        }

        // 1) Installment pledge with schedule, partially paid via the ledger.
        $installment = Pledge::create([
            'pledge_ref' => $references->pledgeReference(),
            'donor_id' => $donors[0]->id,
            'type' => PledgeType::Installment->value,
            'status' => PledgeStatus::Confirmed->value,
            'amount' => 600_000,
            'currency' => 'TZS',
            'pledged_date' => now()->subMonths(2)->toDateString(),
            'expected_date' => now()->addMonths(4)->toDateString(),
            'payment_method' => DonationChannel::Mpesa->value,
            'assigned_to' => $fundraiser?->id,
            'balance' => 600_000,
            'created_by' => $fundraiser?->id,
        ]);
        $pledgeService->generateSchedule($installment, 6, 'monthly', now()->subMonth()->toDateString());

        $donationService->record([
            'donor_id' => $donors[0]->id,
            'pledge_id' => $installment->id,
            'amount' => 200_000,
            'currency' => 'TZS',
            'channel' => DonationChannel::Mpesa->value,
            'reference' => 'PETRA-2026-000001',
            'external_txn_id' => 'SB'.fake()->numerify('########'),
            'paid_at' => now()->subDays(20)->toDateString(),
        ], $finance);

        // 2) Monthly pledge, on track.
        $monthly = Pledge::create([
            'pledge_ref' => $references->pledgeReference(),
            'donor_id' => $donors[1]->id,
            'type' => PledgeType::Monthly->value,
            'status' => PledgeStatus::Confirmed->value,
            'amount' => 1_200_000,
            'currency' => 'TZS',
            'pledged_date' => now()->subMonth()->toDateString(),
            'expected_date' => now()->addMonths(11)->toDateString(),
            'payment_method' => DonationChannel::CrdbBank->value,
            'assigned_to' => $fundraiser?->id,
            'balance' => 1_200_000,
            'created_by' => $fundraiser?->id,
        ]);
        $pledgeService->generateSchedule($monthly, 12, 'monthly', now()->toDateString());

        // 3) Overdue pledges across the aging buckets.
        foreach ([[2, 15, 350_000], [3, 45, 500_000], [4, 75, 250_000], [5, 120, 800_000]] as [$i, $days, $amount]) {
            Pledge::create([
                'pledge_ref' => $references->pledgeReference(),
                'donor_id' => $donors[$i]->id,
                'type' => PledgeType::OneTime->value,
                'status' => PledgeStatus::Overdue->value,
                'amount' => $amount,
                'currency' => 'TZS',
                'pledged_date' => now()->subDays($days + 30)->toDateString(),
                'expected_date' => now()->subDays($days)->toDateString(),
                'payment_method' => DonationChannel::Mpesa->value,
                'assigned_to' => $fundraiser?->id,
                'balance' => $amount,
                'created_by' => $fundraiser?->id,
            ]);
        }

        // 4) Direct posted donations (below threshold) without pledges.
        foreach ([[6, 90_000, DonationChannel::Cash], [7, 450_000, DonationChannel::Mpesa]] as [$i, $amount, $channel]) {
            $donationService->record([
                'donor_id' => $donors[$i]->id,
                'amount' => $amount,
                'currency' => 'TZS',
                'channel' => $channel->value,
                'paid_at' => now()->subDays(5)->toDateString(),
            ], $finance);
        }

        // 5) Over-threshold donation -> lands Pending for the maker-checker demo.
        $donationService->record([
            'donor_id' => $donors[8]->id,
            'amount' => 1_500_000,
            'currency' => 'TZS',
            'channel' => DonationChannel::CrdbBank->value,
            'external_txn_id' => 'FT'.fake()->numerify('########'),
            'paid_at' => now()->subDay()->toDateString(),
        ], $finance);
    }
}
