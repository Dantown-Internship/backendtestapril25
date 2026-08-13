<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use App\Services\ExpenseListCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_endpoints_require_authentication(): void
    {
        $this->getJson('/api/expenses')->assertUnauthorized();
        $this->postJson('/api/expenses')->assertUnauthorized();
        $this->putJson('/api/expenses/1')->assertUnauthorized();
        $this->deleteJson('/api/expenses/1')->assertUnauthorized();
    }

    public function test_every_role_can_list_and_create_its_own_expenses(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            Sanctum::actingAs($user);

            $this->getJson('/api/expenses')->assertOk();
            $this->postJson('/api/expenses', [
                'title' => "{$role->value} expense",
                'amount' => '125.50',
                'category' => 'Travel',
            ])
                ->assertCreated()
                ->assertJsonPath('data.company_id', $user->company_id)
                ->assertJsonPath('data.user.id', $user->id);

            $this->app['auth']->forgetGuards();
        }
    }

    public function test_expense_creation_rejects_forged_tenant_and_owner_ids(): void
    {
        $employee = User::factory()->create();
        $outsider = User::factory()->create();
        Sanctum::actingAs($employee);

        $this->postJson('/api/expenses', [
            'company_id' => $outsider->company_id,
            'user_id' => $outsider->id,
            'title' => 'Forged expense',
            'amount' => '50.00',
            'category' => 'Office',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id', 'user_id']);

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_expense_list_is_tenant_scoped_paginated_and_searchable(): void
    {
        $company = Company::factory()->create();
        $employee = User::factory()->create(['company_id' => $company->id]);
        Expense::factory()->create([
            'company_id' => $company->id,
            'user_id' => $employee->id,
            'title' => 'Lagos flight',
            'category' => 'Travel',
        ]);
        $literalWildcard = Expense::factory()->create([
            'company_id' => $company->id,
            'user_id' => $employee->id,
            'title' => 'Budget at 100%',
            'category' => 'Office',
        ]);
        Expense::factory()->create([
            'company_id' => $company->id,
            'user_id' => $employee->id,
            'title' => 'Budget at 1000',
            'category' => 'Software',
        ]);
        $outsiderExpense = Expense::factory()->create();
        Sanctum::actingAs($employee);

        $response = $this->getJson('/api/expenses?search=travel&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Lagos flight')
            ->assertJsonStructure(['data' => [['user' => ['id', 'name', 'email']]], 'links', 'meta']);

        $this->assertStringContainsString('search=travel', $response->json('links.first'));
        $this->assertNotSame($outsiderExpense->id, $response->json('data.0.id'));

        $this->getJson('/api/expenses?search=%25')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $literalWildcard->id);

        $this->getJson('/api/expenses?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_expense_list_eager_loads_users_with_a_constant_query_count(): void
    {
        $employee = User::factory()->create();
        Expense::factory()->count(10)->create([
            'company_id' => $employee->company_id,
            'user_id' => $employee->id,
        ]);
        Sanctum::actingAs($employee);
        $employee->unsetRelation('company');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->getJson('/api/expenses')->assertOk()->assertJsonCount(10, 'data');

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
    }

    public function test_expense_list_cache_is_scoped_by_tenant_filters_and_pagination(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();
        Expense::factory()->create([
            'company_id' => $firstUser->company_id,
            'user_id' => $firstUser->id,
            'title' => 'First tenant travel',
            'category' => 'Travel',
        ]);
        Expense::factory()->create([
            'company_id' => $secondUser->company_id,
            'user_id' => $secondUser->id,
            'title' => 'Second tenant office',
            'category' => 'Office',
        ]);
        $cache = app(ExpenseListCache::class);

        $this->assertNotSame(
            $cache->listKey($firstUser->company_id, '', 1, 15),
            $cache->listKey($secondUser->company_id, '', 1, 15),
        );
        $this->assertNotSame(
            $cache->listKey($firstUser->company_id, 'Travel', 1, 15),
            $cache->listKey($firstUser->company_id, 'Office', 1, 15),
        );
        $this->assertNotSame(
            $cache->listKey($firstUser->company_id, '', 1, 15),
            $cache->listKey($firstUser->company_id, '', 2, 15),
        );

        Sanctum::actingAs($firstUser);
        $this->getJson('/api/expenses')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'First tenant travel');

        Sanctum::actingAs($secondUser);
        $this->getJson('/api/expenses')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Second tenant office');
    }

    public function test_cached_expense_list_is_reused_until_the_company_generation_changes(): void
    {
        $employee = User::factory()->create();
        $expense = Expense::factory()->create([
            'company_id' => $employee->company_id,
            'user_id' => $employee->id,
            'title' => 'Cached title',
        ]);
        Sanctum::actingAs($employee);

        $this->getJson('/api/expenses')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Cached title');

        $expense->update(['title' => 'Direct database change']);

        $this->getJson('/api/expenses')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Cached title');

        app(ExpenseListCache::class)->invalidateCompany($employee->company_id);

        $this->getJson('/api/expenses')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Direct database change');
    }

    public function test_expense_writes_invalidate_only_the_affected_company_cache(): void
    {
        $firstCompany = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $firstCompany->id]);
        $manager = User::factory()->manager()->create(['company_id' => $firstCompany->id]);
        $expense = Expense::factory()->create([
            'company_id' => $firstCompany->id,
            'user_id' => $admin->id,
        ]);
        $secondUser = User::factory()->create();
        $cache = app(ExpenseListCache::class);
        $secondGeneration = $cache->generation($secondUser->company_id);

        Sanctum::actingAs($admin);
        $generation = $cache->generation($firstCompany->id);
        $this->postJson('/api/expenses', [
            'title' => 'Created expense',
            'amount' => '15.00',
            'category' => 'Office',
        ])->assertCreated();
        $this->assertSame($generation + 1, $cache->generation($firstCompany->id));

        Sanctum::actingAs($manager);
        $generation = $cache->generation($firstCompany->id);
        $this->putJson(
            "/api/expenses/{$expense->id}",
            $this->updatePayload('Updated expense'),
        )->assertOk();
        $this->assertSame($generation + 1, $cache->generation($firstCompany->id));

        Sanctum::actingAs($admin);
        $generation = $cache->generation($firstCompany->id);
        $this->deleteJson("/api/expenses/{$expense->id}")->assertNoContent();
        $this->assertSame($generation + 1, $cache->generation($firstCompany->id));
        $this->assertSame($secondGeneration, $cache->generation($secondUser->company_id));
    }

    public function test_only_managers_and_admins_can_update_company_expenses(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $manager = User::factory()->manager()->create(['company_id' => $company->id]);
        $employee = User::factory()->create(['company_id' => $company->id]);
        $expense = Expense::factory()->create([
            'company_id' => $company->id,
            'user_id' => $employee->id,
        ]);

        Sanctum::actingAs($employee);
        $this->putJson("/api/expenses/{$expense->id}", $this->updatePayload('Employee edit'))
            ->assertForbidden();

        Sanctum::actingAs($manager);
        $this->putJson("/api/expenses/{$expense->id}", $this->updatePayload('Manager edit'))
            ->assertOk()
            ->assertJsonPath('data.title', 'Manager edit');

        Sanctum::actingAs($admin);
        $this->putJson("/api/expenses/{$expense->id}", $this->updatePayload('Admin edit'))
            ->assertOk()
            ->assertJsonPath('data.title', 'Admin edit');
    }

    public function test_only_admins_can_delete_company_expenses(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $manager = User::factory()->manager()->create(['company_id' => $company->id]);
        $employee = User::factory()->create(['company_id' => $company->id]);
        $expense = Expense::factory()->create([
            'company_id' => $company->id,
            'user_id' => $employee->id,
        ]);

        Sanctum::actingAs($employee);
        $this->deleteJson("/api/expenses/{$expense->id}")->assertForbidden();

        Sanctum::actingAs($manager);
        $this->deleteJson("/api/expenses/{$expense->id}")->assertForbidden();

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/expenses/{$expense->id}")->assertNoContent();

        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_cross_tenant_expenses_return_not_found_for_update_and_delete(): void
    {
        $manager = User::factory()->manager()->create();
        $admin = User::factory()->admin()->create(['company_id' => $manager->company_id]);
        $outsiderExpense = Expense::factory()->create();

        Sanctum::actingAs($manager);
        $this->putJson(
            "/api/expenses/{$outsiderExpense->id}",
            $this->updatePayload('Cross-tenant edit'),
        )->assertNotFound();

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/expenses/{$outsiderExpense->id}")->assertNotFound();

        $this->assertDatabaseHas('expenses', ['id' => $outsiderExpense->id]);
    }

    public function test_update_audit_contains_actor_company_and_old_and_new_snapshots(): void
    {
        $company = Company::factory()->create();
        $manager = User::factory()->manager()->create(['company_id' => $company->id]);
        $owner = User::factory()->create(['company_id' => $company->id]);
        $expense = Expense::factory()->create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'title' => 'Old title',
            'amount' => '20.00',
            'category' => 'Old category',
        ]);
        Sanctum::actingAs($manager);

        $this->putJson("/api/expenses/{$expense->id}", [
            'title' => 'New title',
            'amount' => '42.50',
            'category' => 'New category',
        ])->assertOk();

        $audit = AuditLog::query()->sole();

        $this->assertSame($manager->id, $audit->user_id);
        $this->assertSame($company->id, $audit->company_id);
        $this->assertSame('expense.updated', $audit->action);
        $this->assertSame('Old title', $audit->changes['old']['title']);
        $this->assertSame('20.00', $audit->changes['old']['amount']);
        $this->assertSame('New title', $audit->changes['new']['title']);
        $this->assertSame('42.50', $audit->changes['new']['amount']);
        $this->assertSame($owner->id, $audit->changes['new']['user_id']);
    }

    public function test_delete_audit_preserves_the_final_expense_snapshot(): void
    {
        $admin = User::factory()->admin()->create();
        $expense = Expense::factory()->create([
            'company_id' => $admin->company_id,
            'user_id' => $admin->id,
            'title' => 'Receipt to delete',
        ]);
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/expenses/{$expense->id}")->assertNoContent();

        $audit = AuditLog::query()->sole();

        $this->assertSame('expense.deleted', $audit->action);
        $this->assertSame('Receipt to delete', $audit->changes['old']['title']);
        $this->assertNull($audit->changes['new']);
    }

    public function test_failed_audit_insert_rolls_back_the_expense_update(): void
    {
        $manager = User::factory()->manager()->create();
        $expense = Expense::factory()->create([
            'company_id' => $manager->company_id,
            'user_id' => $manager->id,
            'title' => 'Original title',
        ]);
        Sanctum::actingAs($manager);
        $this->withoutExceptionHandling();
        $cache = app(ExpenseListCache::class);
        $generation = $cache->generation($manager->company_id);

        AuditLog::creating(function (): never {
            throw new RuntimeException('Simulated audit failure');
        });

        try {
            $this->putJson(
                "/api/expenses/{$expense->id}",
                $this->updatePayload('Should roll back'),
            );

            $this->fail('The simulated audit failure was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated audit failure', $exception->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }

        $this->assertSame('Original title', $expense->fresh()->title);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame($generation, $cache->generation($manager->company_id));
    }

    /** @return array{title: string, amount: string, category: string} */
    private function updatePayload(string $title): array
    {
        return [
            'title' => $title,
            'amount' => '75.25',
            'category' => 'Travel',
        ];
    }
}
