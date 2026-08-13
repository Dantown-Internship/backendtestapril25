<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Expense;

class AuditLogTest extends ApiTestCase
{
    public function test_updating_an_expense_records_old_and_new_values(): void
    {
        $company = $this->createCompany();
        $manager = $this->actingAsUser($this->userFor($company, Role::Manager));
        $expense = Expense::factory()->forUser($manager)->create([
            'title' => 'Original title',
            'amount' => 100,
            'category' => 'Travel',
        ]);

        $this->putJson("/api/v1/expenses/{$expense->id}", [
            'title' => 'New title',
            'amount' => 250.50,
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $manager->id,
            'company_id' => $company->id,
            'action' => 'updated',
        ]);

        $audit = AuditLog::where('action', 'updated')->firstOrFail();

        $this->assertSame('Original title', $audit->changes['old']['title']);
        $this->assertSame('New title', $audit->changes['new']['title']);
        // Only the changed attributes are diffed — unchanged fields appear
        // in neither side.
        $this->assertArrayNotHasKey('category', $audit->changes['old']);
        $this->assertArrayNotHasKey('category', $audit->changes['new']);
    }

    public function test_soft_deleting_an_expense_records_the_old_row(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $expense = Expense::factory()->forUser($admin)->create(['title' => 'To be deleted']);

        $this->deleteJson("/api/v1/expenses/{$expense->id}")->assertOk();

        $audit = AuditLog::where('action', 'deleted')->firstOrFail();

        $this->assertSame($admin->id, $audit->user_id);
        $this->assertSame($company->id, $audit->company_id);
        $this->assertSame('To be deleted', $audit->changes['old']['title']);
        $this->assertNull($audit->changes['new']);
    }

    public function test_creating_an_expense_does_not_write_an_audit_row(): void
    {
        $company = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($company));

        $this->postJson('/api/v1/expenses', [
            'title' => 'Create is not audited',
            'amount' => 10,
            'category' => 'Meals',
        ])->assertCreated();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_admin_can_list_their_company_audit_logs(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $expense = Expense::factory()->forUser($admin)->create(['title' => 'Audited']);
        $expense->update(['title' => 'Audited again']);
        $expense->delete();

        $response = $this->getJson('/api/v1/audit-logs')->assertOk();

        $this->assertSame(2, $response->json('meta.total'));
        $this->assertSame('deleted', $response->json('data.0.action')); // newest first
        $this->assertSame($admin->id, $response->json('data.0.user.id'));
    }

    public function test_audit_log_listing_filters_by_action(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $expense = Expense::factory()->forUser($admin)->create();
        $expense->update(['title' => 'Changed']);
        $expense->delete();

        $this->getJson('/api/v1/audit-logs?action=updated')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.action', 'updated');

        $this->getJson('/api/v1/audit-logs?action=deleted')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.action', 'deleted');
    }

    public function test_audit_log_listing_is_admin_only(): void
    {
        $company = $this->createCompany();
        $this->actingAsUser($this->userFor($company, Role::Manager));

        $this->getJson('/api/v1/audit-logs')->assertForbidden();
    }

    public function test_audit_log_listing_is_tenant_isolated(): void
    {
        $acme = $this->createCompany();
        $globex = $this->createCompany();
        $globexAdmin = $this->userFor($globex, Role::Admin);
        $foreignExpense = Expense::factory()->forUser($globexAdmin)->create();
        $foreignExpense->update(['title' => 'Globex change']);

        $this->actingAsUser($this->userFor($acme, Role::Admin));

        $this->getJson('/api/v1/audit-logs')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }
}
