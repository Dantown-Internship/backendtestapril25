<?php

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;

it('lists only company expenses with search and eager loaded users', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $employee = User::factory()->employee()->for($company)->create();
    $otherEmployee = User::factory()->employee()->for($otherCompany)->create();

    Expense::factory()->forUser($employee)->create([
        'title' => 'Client flight',
        'category' => 'Travel',
    ]);
    Expense::factory()->forUser($employee)->create([
        'title' => 'Team lunch',
        'category' => 'Meals',
    ]);
    Expense::factory()->forUser($otherEmployee)->create([
        'title' => 'Client flight',
        'category' => 'Travel',
    ]);

    $this->actingAs($employee, 'sanctum')
        ->getJson('/api/expenses?search=flight')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.company_id', $company->id)
        ->assertJsonStructure(['data' => [['user' => ['id', 'name', 'email']]]]);
});

it('creates expenses for the authenticated users company', function () {
    $company = Company::factory()->create();
    $employee = User::factory()->employee()->for($company)->create();

    $this->actingAs($employee, 'sanctum')->postJson('/api/expenses', [
        'title' => 'Figma subscription',
        'amount' => 49.99,
        'category' => 'Software',
    ])->assertCreated()
        ->assertJsonPath('expense.company_id', $company->id)
        ->assertJsonPath('expense.user_id', $employee->id);
});

it('restricts updates and deletes by role and tenant', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $employee = User::factory()->employee()->for($company)->create();
    $manager = User::factory()->manager()->for($company)->create();
    $admin = User::factory()->admin()->for($company)->create();
    $otherEmployee = User::factory()->employee()->for($otherCompany)->create();
    $expense = Expense::factory()->forUser($employee)->create(['title' => 'Old title']);
    $otherExpense = Expense::factory()->forUser($otherEmployee)->create();

    $this->actingAs($employee, 'sanctum')
        ->putJson("/api/expenses/{$expense->id}", ['title' => 'Blocked'])
        ->assertForbidden();

    $this->actingAs($manager, 'sanctum')
        ->putJson("/api/expenses/{$otherExpense->id}", ['title' => 'No leak'])
        ->assertNotFound();

    $this->actingAs($manager, 'sanctum')
        ->putJson("/api/expenses/{$expense->id}", ['title' => 'Manager title'])
        ->assertOk()
        ->assertJsonPath('expense.title', 'Manager title');

    $this->actingAs($manager, 'sanctum')
        ->deleteJson("/api/expenses/{$expense->id}")
        ->assertForbidden();

    $this->actingAs($admin, 'sanctum')
        ->deleteJson("/api/expenses/{$expense->id}")
        ->assertOk();
});

it('logs old and new values for expense updates and deletes', function () {
    $company = Company::factory()->create();
    $admin = User::factory()->admin()->for($company)->create();
    $expense = Expense::factory()->forUser($admin)->create([
        'title' => 'Taxi',
        'amount' => 25,
        'category' => 'Travel',
    ]);

    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/expenses/{$expense->id}", [
            'title' => 'Airport taxi',
            'amount' => 40,
        ])
        ->assertOk();

    $updateLog = AuditLog::query()->where('action', 'expense.updated')->firstOrFail();
    expect($updateLog->changes['old']['title'])->toBe('Taxi')
        ->and($updateLog->changes['new']['title'])->toBe('Airport taxi');

    $this->actingAs($admin, 'sanctum')
        ->deleteJson("/api/expenses/{$expense->id}")
        ->assertOk();

    $deleteLog = AuditLog::query()->where('action', 'expense.deleted')->firstOrFail();
    expect($deleteLog->changes['old']['title'])->toBe('Airport taxi')
        ->and($deleteLog->changes['new'])->toBeNull();
});

it('lets admins list only their company audit logs', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $admin = User::factory()->admin()->for($company)->create();
    $manager = User::factory()->manager()->for($company)->create();
    $otherAdmin = User::factory()->admin()->for($otherCompany)->create();

    AuditLog::create([
        'user_id' => $admin->id,
        'company_id' => $company->id,
        'action' => 'expense.updated',
        'changes' => ['expense_id' => 1, 'old' => ['title' => 'Old'], 'new' => ['title' => 'New']],
    ]);

    AuditLog::create([
        'user_id' => $otherAdmin->id,
        'company_id' => $otherCompany->id,
        'action' => 'expense.deleted',
        'changes' => ['expense_id' => 2, 'old' => ['title' => 'Other'], 'new' => null],
    ]);

    $this->actingAs($manager, 'sanctum')
        ->getJson('/api/audit-logs')
        ->assertForbidden();

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/audit-logs?action=expense.updated')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.company_id', $company->id)
        ->assertJsonPath('data.0.action', 'expense.updated')
        ->assertJsonStructure(['data' => [['user' => ['id', 'name', 'email']]]]);
});
