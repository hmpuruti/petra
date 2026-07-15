<?php

namespace Database\Seeders;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\RecognitionPreference;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Fund;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * A deterministic twelve-month donation history for the public transparency
 * page. Rows use a dedicated code prefix, making the seeder safe to rerun.
 */
class TransparencyDonationSeeder extends Seeder
{
    public function run(): void
    {
        $finance = User::where('email', 'finance@petraelderlycentre.or.tz')->first()
            ?? User::first();

        $donorIds = Donor::query()
            ->where('recognition_preference', '!=', RecognitionPreference::DoNotPublish->value)
            ->orderBy('id')
            ->pluck('id')
            ->values();

        $campaigns = Campaign::query()
            ->where('is_public', true)
            ->orderBy('id')
            ->get(['id', 'fund_id', 'is_restricted']);
        $fundIds = Fund::query()->where('is_active', true)->orderBy('id')->pluck('id')->values();

        $amounts = [45_000, 75_000, 120_000, 180_000, 250_000, 350_000, 500_000, 650_000, 850_000];
        $channels = [
            DonationChannel::Mpesa,
            DonationChannel::CrdbBank,
            DonationChannel::Cash,
            DonationChannel::ChurchGroup,
            DonationChannel::Diaspora,
            DonationChannel::Corporate,
        ];

        $row = 0;

        for ($month = 0; $month < 12; $month++) {
            for ($slot = 0; $slot < 3; $slot++) {
                $paidAt = now()->subMonthsNoOverflow($month)->subDays($slot * 7)->startOfDay();
                $campaign = $campaigns->isNotEmpty() && $row % 4 !== 3
                    ? $campaigns[$row % $campaigns->count()]
                    : null;
                $fundId = $campaign?->fund_id
                    ?? ($fundIds->isNotEmpty() ? $fundIds[$row % $fundIds->count()] : null);

                Donation::updateOrCreate(
                    ['donation_code' => sprintf('PETRA-DEMO-%03d', $row + 1)],
                    [
                        'donor_id' => $donorIds->isNotEmpty()
                            ? $donorIds[$row % $donorIds->count()]
                            : null,
                        'amount' => $amounts[$row % count($amounts)],
                        'currency' => 'TZS',
                        'channel' => $channels[$row % count($channels)]->value,
                        'reference' => sprintf('DEMO-TRANSPARENCY-%03d', $row + 1),
                        'paid_at' => $paidAt->toDateString(),
                        'recorded_at' => $paidAt,
                        'campaign_id' => $campaign?->id,
                        'fund_id' => $fundId,
                        'is_restricted' => (bool) ($campaign?->is_restricted ?? false),
                        'status' => $row % 2 === 0
                            ? DonationStatus::Reconciled->value
                            : DonationStatus::Posted->value,
                        'created_by' => $finance?->id,
                    ],
                );

                $row++;
            }
        }

        Campaign::query()
            ->whereIn('id', $campaigns->pluck('id'))
            ->get()
            ->each->recalculateTotals();
        Cache::forget('transparency.public');
    }
}
