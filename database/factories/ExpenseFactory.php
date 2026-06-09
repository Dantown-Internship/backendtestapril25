<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create();

        return [
            'company_id' => $company->id,
            'user_id' => $user->id,
            'title' => fake()->words(3, true),
            'amount' => fake()->randomFloat(2, 10, 5000),
            'category' => fake()->randomElement(['Travel', 'Meals', 'Office', 'Software']),
        ];
    }
}
