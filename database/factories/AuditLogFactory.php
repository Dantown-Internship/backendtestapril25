<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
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
            'action' => 'expense.updated',
            'changes' => [
                'old' => ['title' => 'Old expense'],
                'new' => ['title' => 'Updated expense'],
            ],
        ];
    }
}
