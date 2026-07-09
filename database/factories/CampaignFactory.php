<?php

namespace Database\Factories;

use App\Enum\CampaignStatus;
use App\Enum\CampaignType;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'code' => 'PETRA-CMP-'.fake()->unique()->numerify('###'),
            'title' => Str::title($title),
            'slug' => Str::slug($title),
            'type' => CampaignType::General->value,
            'status' => CampaignStatus::Active->value,
            'target_amount' => fake()->randomFloat(2, 1_000_000, 30_000_000),
            'currency' => 'TZS',
            'is_public' => true,
            'is_restricted' => false,
        ];
    }
}
