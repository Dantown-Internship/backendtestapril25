<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_id' => fn (array $attrs) => User::findOrFail($attrs['user_id'])->company_id,
            'title' => fake()->sentence(3),
            'amount' => fake()->numberBetween(500, 200_000),
            'category' => fake()->randomElement(['Travel', 'Meals', 'Office', 'Software']),
        ];
    }
}
