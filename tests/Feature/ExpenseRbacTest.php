<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExpenseRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_create_but_not_update_or_delete_expenses(): void
    {
        $company = Company::factory()->create();
        $employee = User::factory()->for($company)->create();
        $expense = Expense::factory()->for($company)->for($employee)->create();

        Sanctum::actingAs($employee);

        $this->postJson('/api/expenses', [
            'title' => 'Taxi',
            'amount' => 12.5,
            'category' => 'Travel',
        ])->assertCreated();

        $this->putJson("/api/expenses/{$expense->id}", ['title' => 'Changed'])
            ->assertForbidden();

        $this->deleteJson("/api/expenses/{$expense->id}")
            ->assertForbidden();
    }

    public function test_manager_can_update_but_not_delete_expenses(): void
    {
        $company = Company::factory()->create();
        $manager = User::factory()->for($company)->manager()->create();
        $expense = Expense::factory()->for($company)->for($manager)->create();

        Sanctum::actingAs($manager);

        $this->putJson("/api/expenses/{$expense->id}", ['title' => 'Changed'])
            ->assertOk();

        $this->deleteJson("/api/expenses/{$expense->id}")
            ->assertForbidden();
    }

    public function test_admin_can_delete_expenses(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->admin()->create();
        $expense = Expense::factory()->for($company)->for($admin)->create();

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/expenses/{$expense->id}")->assertNoContent();

        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_only_admins_can_manage_users(): void
    {
        $company = Company::factory()->create();
        $manager = User::factory()->for($company)->manager()->create();

        Sanctum::actingAs($manager);

        $this->getJson('/api/users')->assertForbidden();
    }
}
