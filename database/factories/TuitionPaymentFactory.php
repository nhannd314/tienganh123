<?php

namespace Database\Factories;

use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TuitionPayment>
 */
class TuitionPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'month' => now()->startOfMonth()->toDateString(),
            'amount' => fake()->numberBetween(2, 10) * 100_000,
            'note' => null,
        ];
    }
}
