<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user' => User::factory()->create()->username,
            'expense' => fake()->randomElement([
                'Groceries',
                'Coffee & Snacks',
                'Internet Bill',
                'Electricity Bill',
                'Public Transport',
                'Books & Supplies',
                'Dining Out',
            ]),
            'total' => fake()->numberBetween(10, 500),
            'date' => fake()->dateTimeBetween('-2 months', 'now')->format('Y-m-d'),
        ];
    }
}
