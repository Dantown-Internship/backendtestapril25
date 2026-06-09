<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_expenses_are_scoped_to_authenticated_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $user = User::factory()->for($company)->create();
        Expense::factory()->for($company)->for($user)->create(['title' => 'Visible expense']);
        Expense::factory()->for($otherCompany)->create(['title' => 'Hidden expense']);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/expenses');

        $response->assertOk()
            ->assertJsonFragment(['title' => 'Visible expense'])
            ->assertJsonMissing(['title' => 'Hidden expense']);
    }

    public function test_employee_cannot_update_or_delete_expenses(): void
    {
        $company = Company::factory()->create();
        $employee = User::factory()->for($company)->create();
        $expense = Expense::factory()->for($company)->for($employee)->create();

        $this->actingAs($employee, 'sanctum')
            ->putJson("/api/expenses/{$expense->id}", ['title' => 'Denied'])
            ->assertForbidden();

        $this->actingAs($employee, 'sanctum')
            ->deleteJson("/api/expenses/{$expense->id}")
            ->assertForbidden();
    }

    public function test_manager_can_update_expense_and_audit_log_is_created(): void
    {
        $company = Company::factory()->create();
        $manager = User::factory()->manager()->for($company)->create();
        $employee = User::factory()->for($company)->create();
        $expense = Expense::factory()->for($company)->for($employee)->create(['title' => 'Old title']);

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/expenses/{$expense->id}", ['title' => 'New title'])
            ->assertOk()
            ->assertJsonFragment(['title' => 'New title']);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $manager->id,
            'company_id' => $company->id,
            'action' => 'expense.updated',
        ]);

        $log = AuditLog::first();

        $this->assertSame('Old title', $log->changes['old']['title']);
        $this->assertSame('New title', $log->changes['new']['title']);
    }

    public function test_admin_can_manage_users_only_inside_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $admin = User::factory()->admin()->for($company)->create();
        $user = User::factory()->for($company)->create();
        $otherUser = User::factory()->for($otherCompany)->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/users/{$user->id}", ['role' => 'Manager'])
            ->assertOk()
            ->assertJsonFragment(['role' => 'Manager']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/users/{$otherUser->id}", ['role' => 'Manager'])
            ->assertNotFound();
    }
}
