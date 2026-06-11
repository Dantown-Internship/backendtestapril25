<?php

use App\Enums\Role;
use App\Models\Expense;
use App\Models\User;
use App\Support\ExpenseCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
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
        ->assertJsonCount(15, 'data.expenses.data')
        ->assertJsonPath('data.expenses.total', 20);
});

it('searches expenses by title and category', function () {
    $user = employee();
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id, 'title' => 'Flight to Lagos', 'category' => 'Travel']);
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id, 'title' => 'Team lunch', 'category' => 'Meals']);

    Sanctum::actingAs($user);

    $this->getJson('/api/expenses?filter[search]=Flight')->assertOk()->assertJsonCount(1, 'data.expenses.data');
    $this->getJson('/api/expenses?filter[search]=Meals')->assertOk()->assertJsonCount(1, 'data.expenses.data');
});

it('clamps per_page to a sane range', function () {
    $user = employee();
    Expense::factory()->count(2)->create(['company_id' => $user->company_id, 'user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/expenses?perPage=0')->assertOk();
    $this->getJson('/api/expenses?perPage=1')->assertOk()->assertJsonCount(1, 'data.expenses.data');
});

it('sorts expenses by an allowed column', function () {
    $user = employee();
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id, 'amount' => 300]);
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id, 'amount' => 100]);
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id, 'amount' => 200]);

    Sanctum::actingAs($user);

    $this->getJson('/api/expenses?sort=amount')
        ->assertOk()
        ->assertJsonPath('data.expenses.data.0.amount', 100)
        ->assertJsonPath('data.expenses.data.1.amount', 200)
        ->assertJsonPath('data.expenses.data.2.amount', 300);
});

it('rejects sorting by a non-allowed column', function () {
    $user = employee();
    Sanctum::actingAs($user);

    $this->getJson('/api/expenses?sort=hacker')->assertBadRequest();
});

it('partially updates an expense leaving other fields intact', function () {
    $manager = User::factory()->create(['role' => Role::Manager]);
    $expense = Expense::factory()->create(['company_id' => $manager->company_id, 'user_id' => $manager->id, 'title' => 'Original', 'amount' => 5000, 'category' => 'Office']);

    Sanctum::actingAs($manager);

    $this->patchJson("/api/expenses/{$expense->uuid}", ['amount' => 7500])
        ->assertOk()
        ->assertJsonPath('data.expense.amount', 7500)
        ->assertJsonPath('data.expense.title', 'Original')
        ->assertJsonPath('data.expense.category', 'Office');
});

it('lets an employee create an expense for their company', function () {
    $user = employee();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/expenses', ['title' => 'Taxi', 'amount' => 1250, 'category' => 'Travel'])
        ->assertCreated()
        ->assertJsonPath('data.expense.title', 'Taxi')
        ->assertJsonPath('data.expense.amount', 1250)
        ->assertJsonMissingPath('data.expense.id');

    expect($response->json('data.expense.uuid'))->not->toBeNull();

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

    $this->putJson("/api/expenses/{$expense->uuid}", ['title' => 'Hacked', 'amount' => 1, 'category' => 'Misc'])
        ->assertForbidden();
});

it('lets managers update but not delete expenses', function () {
    $manager = User::factory()->create(['role' => Role::Manager]);
    $expense = Expense::factory()->create(['company_id' => $manager->company_id, 'user_id' => $manager->id]);

    Sanctum::actingAs($manager);

    $this->putJson("/api/expenses/{$expense->uuid}", ['title' => 'Updated', 'amount' => 9900, 'category' => 'Office'])
        ->assertOk()
        ->assertJsonPath('data.expense.title', 'Updated');

    $this->deleteJson("/api/expenses/{$expense->uuid}")->assertForbidden();
});

it('lets admins delete expenses', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $expense = Expense::factory()->create(['company_id' => $admin->company_id, 'user_id' => $admin->id]);

    Sanctum::actingAs($admin);

    $this->deleteJson("/api/expenses/{$expense->uuid}")->assertNoContent();
    expect(Expense::count())->toBe(0);
});

it('returns 404 when accessing another company expense', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $foreign = Expense::factory()->create(); // other company

    Sanctum::actingAs($admin);

    $this->putJson("/api/expenses/{$foreign->uuid}", ['title' => 'X', 'amount' => 1, 'category' => 'X'])->assertNotFound();
    $this->deleteJson("/api/expenses/{$foreign->uuid}")->assertNotFound();
});

it('rejects unauthenticated access', function () {
    $this->getJson('/api/expenses')->assertUnauthorized();
});

it('caches the expense list and invalidates on write', function () {
    $user = employee();
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/expenses')->assertOk()->assertJsonPath('data.expenses.total', 1);

    // The factory create above already bumped the version via the observer (seed 1 → 2)
    expect(Cache::get(ExpenseCache::versionKey($user->company_id)))->toBe(2);

    // Creating an expense bumps the version → next read is fresh
    $this->postJson('/api/expenses', ['title' => 'New', 'amount' => 500, 'category' => 'Misc'])->assertCreated();

    expect(Cache::get(ExpenseCache::versionKey($user->company_id)))->toBe(3);

    $this->getJson('/api/expenses')->assertOk()->assertJsonPath('data.expenses.total', 2);
});

it('serves repeat reads from cache until invalidated', function () {
    $user = employee();
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id]);
    Sanctum::actingAs($user);

    $this->getJson('/api/expenses')->assertJsonPath('data.expenses.total', 1); // populates cache

    // Insert via the query builder — bypasses model events, so no bump, version unchanged
    Expense::query()->insert([
        'uuid' => (string) Str::uuid(),
        'company_id' => $user->company_id,
        'user_id' => $user->id,
        'title' => 'Stealth insert',
        'amount' => 100,
        'category' => 'Misc',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Cached payload still served: stale total proves the hit
    $this->getJson('/api/expenses')->assertJsonPath('data.expenses.total', 1);
});
