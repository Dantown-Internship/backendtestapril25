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
            'title' => fake()->sentence(3),
            'amount' => fake()->randomFloat(2, 1, 1000),
            'category' => fake()->randomElement([
                'Travel',
                'Meals',
                'Software',
                'Office Supplies',
                'Utilities',
            ]),
        ];
    }

    /**
     * Link the expense to an existing user and their company.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
            'company_id' => $user->company_id,
        ]);
    }

    /**
     * Ensure every expense ends up owned by a user and their company.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Expense $expense) {
            $user = User::find($expense->user_id) ?? User::factory()->create();

            $expense->user_id = $user->id;
            $expense->company_id = $user->company_id;
        });
    }
}
