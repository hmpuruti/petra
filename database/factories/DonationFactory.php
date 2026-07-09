<?php

namespace Database\Factories;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Models\Donation;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    protected $model = Donation::class;

    public function definition(): array
    {
        return [
            'donation_code' => 'PETRA-DN-'.fake()->unique()->numerify('######'),
            'donor_id' => Donor::factory(),
            'amount' => fake()->randomFloat(2, 10_000, 900_000),
            'currency' => 'TZS',
            'channel' => fake()->randomElement([DonationChannel::Mpesa, DonationChannel::CrdbBank, DonationChannel::Cash])->value,
            'status' => DonationStatus::Posted->value,
            'paid_at' => now()->subDays(fake()->numberBetween(0, 30))->toDateString(),
            'recorded_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => DonationStatus::Pending->value]);
    }
}
