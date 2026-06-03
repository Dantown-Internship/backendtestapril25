<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
final class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $company = Company::factory();

        return [
            'title' => fake()->sentence(3),
            'amount' => fake()->randomFloat(2, 5, 5000),
            'category' => fake()->randomElement([
                'Travel',
                'Office',
                'Meals',
                'Software',
                'Utilities',
            ]),
            'company_id' => $company,
            'user_id' => User::factory()->for($company),
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $company->id,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $user->company_id,
            'user_id' => $user->id,
        ]);
    }
}
