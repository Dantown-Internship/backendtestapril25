<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\User;
use App\Support\ExpenseCache;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

it('logs old and new values when an expense is updated', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $expense = Expense::factory()->create([
        'company_id' => $admin->company_id, 'user_id' => $admin->id,
        'title' => 'Old title', 'amount' => 10000, 'category' => 'Travel',
    ]);

    Sanctum::actingAs($admin);

    $this->putJson("/api/expenses/{$expense->uuid}", ['title' => 'New title'])->assertOk();

    $log = AuditLog::sole();
    expect($log->action)->toBe('updated')
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->company_id)->toBe($admin->company_id)
        ->and($log->changes['old']['title'])->toBe('Old title')
        ->and($log->changes['new']['title'])->toBe('New title');
});

it('logs a snapshot when an expense is deleted', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $expense = Expense::factory()->create(['company_id' => $admin->company_id, 'user_id' => $admin->id, 'title' => 'Doomed']);

    Sanctum::actingAs($admin);

    $this->deleteJson("/api/expenses/{$expense->uuid}")->assertNoContent();

    $log = AuditLog::sole();
    expect($log->action)->toBe('deleted')
        ->and($log->changes['old']['title'])->toBe('Doomed');
});

it('bumps the cache version on update and delete through the observer', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $expense = Expense::factory()->create(['company_id' => $admin->company_id, 'user_id' => $admin->id]);

    Sanctum::actingAs($admin);

    $version = fn () => Cache::get(ExpenseCache::versionKey($admin->company_id));

    expect($version())->toBe(2); // factory create fired the observer: bump seeded 1, then incremented

    $this->putJson("/api/expenses/{$expense->uuid}", ['title' => 'Changed'])->assertOk();
    expect($version())->toBe(3);

    $this->deleteJson("/api/expenses/{$expense->uuid}")->assertNoContent();
    expect($version())->toBe(4);
});

it('still invalidates the expense cache through the observer', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    Sanctum::actingAs($admin);

    $this->postJson('/api/expenses', ['title' => 'Cached', 'amount' => 500, 'category' => 'Misc'])->assertCreated();

    expect(Cache::get(ExpenseCache::versionKey($admin->company_id)))->toBe(2);
});
