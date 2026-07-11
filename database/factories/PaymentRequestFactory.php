<?php

namespace Database\Factories;

use App\Enum\PaymentRequestStatus;
use App\Models\PaymentRequest;
use App\Services\Payment\PhoneCarrier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentRequest>
 */
class PaymentRequestFactory extends Factory
{
    protected $model = PaymentRequest::class;

    public function definition(): array
    {
        // Draw from the two-digit prefixes DigiCash can actually collect from so
        // the detected carrier always agrees with the generated number.
        $prefix = fake()->randomElement(['74', '75', '76', '65', '71', '67', '68', '69', '78', '61', '62']);
        $phone = '255'.$prefix.fake()->numerify('#######');

        return [
            'reference' => 'PETRA-PAY-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'amount' => fake()->randomFloat(2, 5_000, 500_000),
            'phone' => $phone,
            'carrier' => PhoneCarrier::detect($phone) ?? 'mpesa',
            'status' => PaymentRequestStatus::Pending->value,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => PaymentRequestStatus::Pending->value]);
    }
}
