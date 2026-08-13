<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_an_expense_writes_an_audit_log_with_old_and_new_values(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->admin()->create();
        $expense = Expense::factory()->for($company)->for($admin)->create(['title' => 'Old title']);

        Sanctum::actingAs($admin);

        $this->putJson("/api/expenses/{$expense->id}", ['title' => 'New title'])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'user_id' => $admin->id,
            'action' => 'updated',
        ]);

        $log = $company->run(fn () => AuditLog::first());

        $this->assertSame('Old title', $log->changes['old']['title']);
        $this->assertSame('New title', $log->changes['new']['title']);
    }

    public function test_deleting_an_expense_writes_an_audit_log(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->admin()->create();
        $expense = Expense::factory()->for($company)->for($admin)->create();

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/expenses/{$expense->id}")->assertNoContent();

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'action' => 'deleted',
        ]);
    }
}
