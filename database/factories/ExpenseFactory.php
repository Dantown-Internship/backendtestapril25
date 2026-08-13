<?php

namespace Database\Factories;

use App\Models\Company;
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
            'company_id' => Company::factory(),
            'user_id' => fn (array $attributes) => User::factory()->create([
                'company_id' => $attributes['company_id'],
            ]),
            'title' => fake()->sentence(4),
            'amount' => fake()->randomFloat(2, 1, 10000),
            'category' => fake()->randomElement(['Travel', 'Meals', 'Office', 'Software']),
        ];
    }
}
