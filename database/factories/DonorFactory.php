<?php

namespace Database\Factories;

use App\Enum\DonorStatus;
use App\Enum\DonorType;
use App\Enum\Language;
use App\Enum\RecognitionPreference;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donor>
 */
class DonorFactory extends Factory
{
    protected $model = Donor::class;

    public function definition(): array
    {
        $type = fake()->randomElement(DonorType::cases());
        $isOrg = $type->isOrganisation();

        return [
            'donor_code' => 'PETRA-D-'.fake()->unique()->numerify('######'),
            'type' => $type->value,
            'status' => fake()->randomElement(DonorStatus::cases())->value,
            'name' => $isOrg ? fake()->company() : fake()->name(),
            'org_name' => $isOrg ? fake()->companySuffix() : null,
            'salutation' => $isOrg ? null : fake()->randomElement(['Mr', 'Mrs', 'Ms', 'Dr', 'Rev']),
            'primary_phone' => '2557'.fake()->numerify('########'),
            'email' => fake()->optional(0.7)->safeEmail(),
            'address' => fake()->optional()->city(),
            'country' => 'Tanzania',
            'language' => Language::English->value,
            'recognition_preference' => fake()->randomElement(RecognitionPreference::cases())->value,
            'consent_sms' => fake()->boolean(70),
            'consent_whatsapp' => fake()->boolean(60),
            'consent_email' => fake()->boolean(50),
            'consent_newsletter' => fake()->boolean(40),
            'consent_public_recognition' => fake()->boolean(50),
            'total_received' => fake()->randomFloat(2, 0, 5_000_000),
            'total_pledged' => fake()->randomFloat(2, 0, 2_000_000),
            'lifetime_value' => fake()->randomFloat(2, 0, 7_000_000),
            'last_donation_at' => fake()->optional(0.6)->dateTimeBetween('-1 year'),
        ];
    }
}
