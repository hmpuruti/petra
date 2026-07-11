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
        $phone = '2557'.fake()->numerify('########');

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
