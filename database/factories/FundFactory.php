<?php

namespace Database\Factories;

use App\Enum\FundType;
use App\Models\Fund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fund>
 */
class FundFactory extends Factory
{
    protected $model = Fund::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->words(2, true).' Fund',
            'type' => FundType::Unrestricted->value,
            'is_active' => true,
        ];
    }

    public function restricted(): static
    {
        return $this->state(fn () => ['type' => FundType::Restricted->value]);
    }
}
