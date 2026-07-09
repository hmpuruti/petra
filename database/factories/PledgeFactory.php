<?php

namespace Database\Factories;

use App\Enum\DonationChannel;
use App\Enum\PledgeStatus;
use App\Enum\PledgeType;
use App\Models\Donor;
use App\Models\Pledge;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pledge>
 */
class PledgeFactory extends Factory
{
    protected $model = Pledge::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 50_000, 3_000_000);

        return [
            'pledge_ref' => 'PETRA-PL-'.fake()->unique()->numerify('######'),
            'donor_id' => Donor::factory(),
            'type' => PledgeType::OneTime->value,
            'status' => PledgeStatus::Confirmed->value,
            'amount' => $amount,
            'currency' => 'TZS',
            'pledged_date' => now()->subDays(fake()->numberBetween(1, 60))->toDateString(),
            'expected_date' => now()->addDays(fake()->numberBetween(7, 90))->toDateString(),
            'payment_method' => fake()->randomElement([DonationChannel::Mpesa, DonationChannel::CrdbBank])->value,
            'amount_paid' => 0,
            'balance' => $amount,
        ];
    }

    public function overdueBy(int $days): static
    {
        return $this->state(fn () => [
            'status' => PledgeStatus::Overdue->value,
            'expected_date' => now()->subDays($days)->toDateString(),
        ]);
    }
}
