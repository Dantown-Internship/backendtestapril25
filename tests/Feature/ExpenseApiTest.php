<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_expense()
    {
        $company = Company::create(['name' => 'Test Company', 'email' => 'test@company.com']);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'company_id' => $company->id,
            'role' => 'Admin'
        ]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/expenses', [
            'title' => 'Test Expense',
            'amount' => 100.50,
            'category' => 'Food',
        ]);

        $response->assertStatus(201);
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
            'company_id' => $company1->id, 'role' => 'Employee'
        ]);
        
        $user2 = User::withoutGlobalScopes()->create([
            'name' => 'User 2', 'email' => 'u2@test.com', 'password' => bcrypt('password'),
            'company_id' => $company2->id, 'role' => 'Employee'
        ]);

        Expense::withoutGlobalScopes()->create([
            'company_id' => $company1->id, 'user_id' => $user1->id,
            'title' => 'C1 Expense', 'amount' => 50, 'category' => 'Travel'
        ]);
        
        Expense::withoutGlobalScopes()->create([
            'company_id' => $company2->id, 'user_id' => $user2->id,
            'title' => 'C2 Expense', 'amount' => 100, 'category' => 'Food'
        ]);

        $response = $this->actingAs($user1, 'sanctum')->getJson('/api/expenses');
        
        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $this->assertEquals('C1 Expense', $response->json('data.0.title'));
    }
}
