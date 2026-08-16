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
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => function (array $attributes) {
                return User::factory()->create([
                    'company_id' => $attributes['company_id'],
                ]);
            },
            'title' => fake()->sentence(3),
            'amount' => fake()->randomFloat(2, 5, 5000),
            'category' => fake()->randomElement(['Travel', 'Meals', 'Office Supplies', 'Software', 'Consulting']),
        ];
    }
}
