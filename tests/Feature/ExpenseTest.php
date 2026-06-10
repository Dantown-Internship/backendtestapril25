<?php

use App\Enums\Role;
use App\Models\Expense;
use App\Models\User;
use App\Support\ExpenseCache;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

function employee(array $attrs = []): User
{
    return User::factory()->create([...$attrs, 'role' => Role::Employee]);
}

it('lists only the company expenses, paginated', function () {
    $user = employee();
    Expense::factory()->count(20)->create(['company_id' => $user->company_id, 'user_id' => $user->id]);
    Expense::factory()->create(); // other company

    Sanctum::actingAs($user);

    $this->getJson('/api/expenses')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.total', 20);
});

it('searches expenses by title and category', function () {
    $user = employee();
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id, 'title' => 'Flight to Lagos', 'category' => 'Travel']);
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id, 'title' => 'Team lunch', 'category' => 'Meals']);

    Sanctum::actingAs($user);

    $this->getJson('/api/expenses?search=Flight')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/expenses?search=Meals')->assertOk()->assertJsonCount(1, 'data');
});

it('clamps per_page to a sane range', function () {
    $user = employee();
    Expense::factory()->count(2)->create(['company_id' => $user->company_id, 'user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/expenses?per_page=0')->assertOk();
    $this->getJson('/api/expenses?per_page=1')->assertOk()->assertJsonCount(1, 'data');
});

it('partially updates an expense leaving other fields intact', function () {
    $manager = User::factory()->create(['role' => Role::Manager]);
    $expense = Expense::factory()->create(['company_id' => $manager->company_id, 'user_id' => $manager->id, 'title' => 'Original', 'amount' => 5000, 'category' => 'Office']);

    Sanctum::actingAs($manager);

    $this->patchJson("/api/expenses/{$expense->id}", ['amount' => 7500])
        ->assertOk()
        ->assertJsonPath('data.amount', 7500)
        ->assertJsonPath('data.title', 'Original')
        ->assertJsonPath('data.category', 'Office');
});

it('lets an employee create an expense for their company', function () {
    $user = employee();
    Sanctum::actingAs($user);

    $this->postJson('/api/expenses', ['title' => 'Taxi', 'amount' => 1250, 'category' => 'Travel'])
        ->assertCreated()
        ->assertJsonPath('data.title', 'Taxi')
        ->assertJsonPath('data.amount', 1250);

    expect(Expense::withoutGlobalScope('company')->first()->company_id)->toBe($user->company_id);
});

it('rejects a non-integer amount', function () {
    $user = employee();
    Sanctum::actingAs($user);

    $this->postJson('/api/expenses', ['title' => 'Taxi', 'amount' => 12.5, 'category' => 'Travel'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['amount']);
});

it('forbids employees from updating expenses', function () {
    $user = employee();
    $expense = Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->putJson("/api/expenses/{$expense->id}", ['title' => 'Hacked', 'amount' => 1, 'category' => 'Misc'])
        ->assertForbidden();
});

it('lets managers update but not delete expenses', function () {
    $manager = User::factory()->create(['role' => Role::Manager]);
    $expense = Expense::factory()->create(['company_id' => $manager->company_id, 'user_id' => $manager->id]);

    Sanctum::actingAs($manager);

    $this->putJson("/api/expenses/{$expense->id}", ['title' => 'Updated', 'amount' => 9900, 'category' => 'Office'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Updated');

    $this->deleteJson("/api/expenses/{$expense->id}")->assertForbidden();
});

it('lets admins delete expenses', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $expense = Expense::factory()->create(['company_id' => $admin->company_id, 'user_id' => $admin->id]);

    Sanctum::actingAs($admin);

    $this->deleteJson("/api/expenses/{$expense->id}")->assertNoContent();
    expect(Expense::count())->toBe(0);
});

it('returns 404 when accessing another company expense', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $foreign = Expense::factory()->create(); // other company

    Sanctum::actingAs($admin);

    $this->putJson("/api/expenses/{$foreign->id}", ['title' => 'X', 'amount' => 1, 'category' => 'X'])->assertNotFound();
    $this->deleteJson("/api/expenses/{$foreign->id}")->assertNotFound();
});

it('rejects unauthenticated access', function () {
    $this->getJson('/api/expenses')->assertUnauthorized();
});

it('caches the expense list and invalidates on write', function () {
    $user = employee();
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/expenses')->assertOk()->assertJsonPath('meta.total', 1);

    // A second identical request must be served from cache (same payload)
    expect(Cache::get(ExpenseCache::versionKey($user->company_id)))->toBe(1);

    // Creating an expense bumps the version → next read is fresh
    $this->postJson('/api/expenses', ['title' => 'New', 'amount' => 500, 'category' => 'Misc'])->assertCreated();

    expect(Cache::get(ExpenseCache::versionKey($user->company_id)))->toBe(2);

    $this->getJson('/api/expenses')->assertOk()->assertJsonPath('meta.total', 2);
});

it('serves repeat reads from cache until invalidated', function () {
    $user = employee();
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id]);
    Sanctum::actingAs($user);

    $this->getJson('/api/expenses')->assertJsonPath('meta.total', 1); // populates cache

    // Insert directly via model — no controller, no bump, version unchanged
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id]);

    // Cached payload still served: stale total proves the hit
    $this->getJson('/api/expenses')->assertJsonPath('meta.total', 1);
});
