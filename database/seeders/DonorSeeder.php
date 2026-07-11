<?php

namespace Database\Seeders;

use App\Enum\ContactType;
use App\Enum\DonorStatus;
use App\Enum\DonorType;
use App\Models\Donor;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DonorSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'fundraising@petraelderlycentre.or.tz')->first()
            ?? User::first();
        $tagIds = Tag::pluck('id');

        // Realistic spread of donors, some with contacts + tags.
        Donor::factory()
            ->count(30)
            ->create(['created_by' => $owner?->id, 'relationship_owner_id' => $owner?->id])
            ->each(function (Donor $donor) use ($tagIds) {
                if ($tagIds->isNotEmpty() && fake()->boolean(60)) {
                    $donor->tags()->sync($tagIds->random(fake()->numberBetween(1, 2)));
                }

                if (fake()->boolean(40)) {
                    $donor->contacts()->create([
                        'type' => ContactType::Email->value,
                        'label' => 'Work',
                        'value' => fake()->companyEmail(),
                        'is_primary' => false,
                    ]);
                }
            });

        // Deliberate duplicates to demonstrate detection on the review screen.
        $base = Donor::factory()->create([
            'name' => 'Neema Joseph Mushi',
            'primary_phone' => '255712345678',
            'email' => 'neema.mushi@example.com',
            'type' => DonorType::Individual->value,
            'status' => DonorStatus::Active->value,
            'created_by' => $owner?->id,
        ]);

        // Same phone, slightly different name.
        Donor::factory()->create([
            'name' => 'Neema J. Mushi',
            'primary_phone' => '0712 345 678',
            'email' => null,
            'type' => DonorType::Individual->value,
            'status' => DonorStatus::NewLead->value,
            'created_by' => $owner?->id,
        ]);

        // Same email, different phone.
        Donor::factory()->create([
            'name' => 'N. Mushi',
            'primary_phone' => '255766000111',
            'email' => 'neema.mushi@example.com',
            'type' => DonorType::Individual->value,
            'status' => DonorStatus::Contacted->value,
            'created_by' => $owner?->id,
        ]);

        // A few submitted donation forms (each with a real PETRA reference).
        $references = app(\App\Services\ReferenceGenerator::class);
        $samples = [
            ['Neema Joseph Mushi', 250000, \App\Enum\DonationPurpose::Construction, \App\Enum\DonationChannel::Mpesa],
            ['Grace Foundation', 1500000, \App\Enum\DonationPurpose::Health, \App\Enum\DonationChannel::CrdbBank],
            ['Anonymous Well-wisher', 50000, \App\Enum\DonationPurpose::General, \App\Enum\DonationChannel::Cash],
        ];

        foreach ($samples as [$name, $amount, $purpose, $channel]) {
            \App\Models\DonationForm::create([
                'reference' => $references->donationReference(),
                'donor_name' => $name,
                'amount' => $amount,
                'currency' => 'TZS',
                'purpose' => $purpose->value,
                'payment_method' => $channel->value,
                'recognition_preference' => \App\Enum\RecognitionPreference::ShowName->value,
                'status' => \App\Enum\DonationFormStatus::AwaitingPayment->value,
                'consent' => true,
                'created_by' => $owner?->id,
            ]);
        }
    }
}
