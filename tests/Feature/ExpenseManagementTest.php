<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Expense;

class ExpenseManagementTest extends ApiTestCase
{
    public function test_employee_lists_only_their_company_expenses(): void
    {
        $acme = $this->createCompany();
        $globex = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($acme));

        Expense::factory()->forUser($employee)->count(5)->create();
        Expense::factory()->forUser($this->userFor($globex))->count(7)->create();

        $response = $this->getJson('/api/v1/expenses')->assertOk()->assertJson(['success' => true]);

        $this->assertCount(5, $response->json('data'));
        $this->assertSame(5, $response->json('meta.total'));
    }

    public function test_expense_list_is_paginated_with_meta_and_links(): void
    {
        $company = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($company));

        Expense::factory()->forUser($employee)->count(20)->create();

        $response = $this->getJson('/api/v1/expenses')->assertOk();

        $this->assertCount(15, $response->json('data'));
        $this->assertSame(20, $response->json('meta.total'));
        $this->assertSame(15, $response->json('meta.per_page'));
        $this->assertNotNull($response->json('links.first'));

        $this->getJson('/api/v1/expenses?page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonCount(5, 'data');
    }

    public function test_expense_list_searches_title_and_category(): void
    {
        $company = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($company));

        Expense::factory()->forUser($employee)->create(['title' => 'Client dinner', 'category' => 'Meals']);
        Expense::factory()->forUser($employee)->create(['title' => 'Flight to Lagos', 'category' => 'Travel']);
        Expense::factory()->forUser($employee)->create(['title' => 'Zoom subscription', 'category' => 'Software']);

        $this->getJson('/api/v1/expenses?search=Meals')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Client dinner');

        $this->getJson('/api/v1/expenses?search=software')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'Software');
    }

    public function test_employee_can_create_an_expense_in_their_company(): void
    {
        $company = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($company));

        $this->postJson('/api/v1/expenses', [
            'title' => 'Team lunch',
            'amount' => 120.50,
            'category' => 'Meals',
        ])
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'Team lunch',
                    'category' => 'Meals',
                    'company_id' => $company->id,
                    'user' => ['id' => $employee->id],
                ],
            ]);
    }

    public function test_expense_creation_cannot_force_company_id(): void
    {
        $acme = $this->createCompany();
        $globex = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($acme));

        $this->postJson('/api/v1/expenses', [
            'title' => 'Sneaky',
            'amount' => 10,
            'category' => 'Travel',
            'company_id' => $globex->id,
        ])->assertCreated();

        $this->assertDatabaseHas('expenses', ['title' => 'Sneaky', 'company_id' => $acme->id]);
    }

    public function test_expense_creation_validates_fields(): void
    {
        $company = $this->createCompany();
        $this->actingAsUser($this->userFor($company));

        $this->postJson('/api/v1/expenses', [])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['title', 'amount', 'category']]);

        $this->postJson('/api/v1/expenses', ['title' => 'x', 'amount' => -5, 'category' => 'x'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['amount']]);
    }

    public function test_employee_cannot_update_expenses(): void
    {
        $company = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($company));
        $expense = Expense::factory()->forUser($employee)->create();

        $this->putJson("/api/v1/expenses/{$expense->id}", ['title' => 'changed'])
            ->assertForbidden();
    }

    public function test_manager_can_update_expenses(): void
    {
        $company = $this->createCompany();
        $employee = $this->userFor($company);
        $manager = $this->actingAsUser($this->userFor($company, Role::Manager));
        $expense = Expense::factory()->forUser($employee)->create();

        $this->putJson("/api/v1/expenses/{$expense->id}", [
            'title' => 'Renamed',
            'amount' => 250,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Renamed')
            ->assertJsonPath('data.amount', '250.00');
    }

    public function test_update_validates_fields(): void
    {
        $company = $this->createCompany();
        $manager = $this->actingAsUser($this->userFor($company, Role::Manager));
        $expense = Expense::factory()->forUser($manager)->create();

        $this->putJson("/api/v1/expenses/{$expense->id}", ['amount' => 'lots'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['amount']]);
    }

    public function test_manager_can_soft_delete_their_own_expenses(): void
    {
        $company = $this->createCompany();
        $manager = $this->actingAsUser($this->userFor($company, Role::Manager));
        $expense = Expense::factory()->forUser($manager)->create();

        $this->deleteJson("/api/v1/expenses/{$expense->id}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
    }

    public function test_manager_cannot_delete_another_users_expense(): void
    {
        $company = $this->createCompany();
        $manager = $this->actingAsUser($this->userFor($company, Role::Manager));
        $employee = $this->userFor($company);
        $expense = Expense::factory()->forUser($employee)->create();

        $this->deleteJson("/api/v1/expenses/{$expense->id}")
            ->assertForbidden()
            ->assertJson(['message' => 'You can only delete your own expenses.']);

        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'deleted_at' => null]);
    }

    public function test_admin_can_delete_another_users_expense(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $employee = $this->userFor($company);
        $expense = Expense::factory()->forUser($employee)->create();

        $this->deleteJson("/api/v1/expenses/{$expense->id}")->assertOk();

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
    }

    public function test_admin_can_soft_delete_expenses(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $expense = Expense::factory()->forUser($admin)->create();

        $this->deleteJson("/api/v1/expenses/{$expense->id}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
    }

    public function test_soft_deleted_expenses_are_excluded_from_lists(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));

        Expense::factory()->forUser($admin)->count(3)->create();
        $expense = Expense::factory()->forUser($admin)->create();
        $expense->delete();

        $response = $this->getJson('/api/v1/expenses')->assertOk();
        $this->assertSame(3, $response->json('meta.total'));
    }

    public function test_unauthenticated_expense_access_is_rejected(): void
    {
        $this->getJson('/api/v1/expenses')->assertUnauthorized();
        $this->postJson('/api/v1/expenses', ['title' => 'x', 'amount' => 1, 'category' => 'x'])
            ->assertUnauthorized();
    }

    public function test_admin_can_restore_a_soft_deleted_expense(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $expense = Expense::factory()->forUser($admin)->create(['title' => 'Revivable']);
        $expense->delete();

        $this->postJson("/api/v1/expenses/{$expense->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $expense->id);

        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'deleted_at' => null]);
    }

    public function test_restored_expense_appears_in_lists_and_is_audited(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $expense = Expense::factory()->forUser($admin)->create(['title' => 'Back again']);
        $expense->delete();

        $this->postJson("/api/v1/expenses/{$expense->id}/restore")->assertOk();

        $response = $this->getJson('/api/v1/expenses')->assertOk();
        $this->assertContains($expense->id, collect($response->json('data'))->pluck('id'));

        // Exactly two rows: the delete and the restore — no redundant
        // 'updated' row from the restore's deleted_at clearing.
        $this->assertSame(2, AuditLog::where('company_id', $company->id)->count());
        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'action' => 'restored',
        ]);
    }

    public function test_employee_cannot_restore_expenses(): void
    {
        $company = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($company));
        $expense = Expense::factory()->forUser($employee)->create();
        $expense->delete();

        $this->postJson("/api/v1/expenses/{$expense->id}/restore")->assertForbidden();
    }

    public function test_restore_of_a_live_expense_is_a_404(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $expense = Expense::factory()->forUser($admin)->create();

        $this->postJson("/api/v1/expenses/{$expense->id}/restore")->assertNotFound();
    }
}
