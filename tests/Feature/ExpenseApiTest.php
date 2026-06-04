<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeCompanyAndAdmin(): array
    {
        $company = Company::create(['name' => 'Test Company', 'email' => 'test@company.com']);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'company_id' => $company->id,
            'role' => Role::Admin->value,
        ]);

        return [$company, $admin];
    }

    public function test_admin_can_create_expense()
    {
        [$company, $admin] = $this->makeCompanyAndAdmin();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/expenses', [
            'title' => 'Test Expense',
            'amount' => 100.50,
            'category' => 'Food',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['data' => ['id', 'title', 'amount', 'category']]);
        $this->assertDatabaseHas('expenses', [
            'title' => 'Test Expense',
            'company_id' => $company->id,
        ]);
    }

    public function test_expenses_are_isolated_by_company()
    {
        $company1 = Company::create(['name' => 'Company 1', 'email' => 'c1@test.com']);
        $company2 = Company::create(['name' => 'Company 2', 'email' => 'c2@test.com']);

        $user1 = User::withoutGlobalScopes()->create([
            'name' => 'User 1', 'email' => 'u1@test.com', 'password' => bcrypt('password'),
            'company_id' => $company1->id, 'role' => Role::Employee->value,
        ]);

        $user2 = User::withoutGlobalScopes()->create([
            'name' => 'User 2', 'email' => 'u2@test.com', 'password' => bcrypt('password'),
            'company_id' => $company2->id, 'role' => Role::Employee->value,
        ]);

        Expense::withoutGlobalScopes()->create([
            'company_id' => $company1->id, 'user_id' => $user1->id,
            'title' => 'C1 Expense', 'amount' => 50, 'category' => 'Travel',
        ]);

        Expense::withoutGlobalScopes()->create([
            'company_id' => $company2->id, 'user_id' => $user2->id,
            'title' => 'C2 Expense', 'amount' => 100, 'category' => 'Food',
        ]);

        $response = $this->actingAs($user1, 'sanctum')->getJson('/api/expenses');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $this->assertEquals('C1 Expense', $response->json('data.0.title'));
    }

    public function test_employee_cannot_delete_expense()
    {
        $company = Company::create(['name' => 'Test Company', 'email' => 'test@company.com']);
        $employee = User::withoutGlobalScopes()->create([
            'name' => 'Employee', 'email' => 'employee@test.com', 'password' => bcrypt('password'),
            'company_id' => $company->id, 'role' => Role::Employee->value,
        ]);
        $expense = Expense::withoutGlobalScopes()->create([
            'company_id' => $company->id, 'user_id' => $employee->id,
            'title' => 'An Expense', 'amount' => 25, 'category' => 'Misc',
        ]);

        $response = $this->actingAs($employee, 'sanctum')->deleteJson("/api/expenses/{$expense->id}");

        $response->assertStatus(403);
    }

    public function test_expense_response_has_structured_money_and_resource_format()
    {
        [$company, $admin] = $this->makeCompanyAndAdmin();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/expenses', [
            'title' => 'Money Expense',
            'amount' => 200.00,
            'category' => 'Tech',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.amount.currency', 'NGN');
        $response->assertJsonPath('data.amount.value', '200.00');
        $response->assertJsonStructure([
            'data' => [
                'id', 'title', 'category', 'created_at', 'updated_at',
                'amount' => ['value', 'formatted', 'currency'],
            ],
        ]);
    }
}
