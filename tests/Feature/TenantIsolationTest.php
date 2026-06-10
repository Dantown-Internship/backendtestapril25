<?php

use App\Enums\Role;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

it('creates a company with users relationship', function () {
    $company = Company::factory()->create(['name' => 'Acme Inc', 'email' => 'ops@acme.test']);

    expect($company->name)->toBe('Acme Inc')
        ->and($company->users)->toBeEmpty();
});

it('assigns users to a company with a role', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id, 'role' => Role::Manager]);

    expect($user->company->is($company))->toBeTrue()
        ->and($user->role)->toBe(Role::Manager)
        ->and($company->fresh()->users)->toHaveCount(1);
});

it('scopes expense queries to the authenticated user company', function () {
    $mine = User::factory()->create();
    $other = User::factory()->create(); // different company via factory

    Expense::factory()->create(['company_id' => $mine->company_id, 'user_id' => $mine->id, 'title' => 'Mine']);
    Expense::factory()->create(['company_id' => $other->company_id, 'user_id' => $other->id, 'title' => 'Theirs']);

    Sanctum::actingAs($mine);

    expect(Expense::all())->toHaveCount(1)
        ->and(Expense::first()->title)->toBe('Mine')
        ->and(Expense::withoutGlobalScope('company')->count())->toBe(2);
});

it('returns no expenses when unauthenticated (fail-closed scope)', function () {
    $user = User::factory()->create();
    Expense::factory()->create(['company_id' => $user->company_id, 'user_id' => $user->id]);

    expect(Expense::count())->toBe(0)
        ->and(Expense::withoutGlobalScope('company')->count())->toBe(1);
});

it('auto-fills company_id from the authenticated user on create', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $expense = Expense::create(['user_id' => $user->id, 'title' => 'Taxi', 'amount' => 1250, 'category' => 'Travel']);

    expect($expense->company_id)->toBe($user->company_id);
});

it('auto-assigns a uuid on create for companies, users and expenses', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $expense = Expense::create(['user_id' => $user->id, 'title' => 'Taxi', 'amount' => 1250, 'category' => 'Travel']);

    expect($user->company->uuid)->not->toBeNull()
        ->and($user->uuid)->not->toBeNull()
        ->and($expense->uuid)->not->toBeNull()
        ->and(Str::isUuid($expense->uuid))->toBeTrue();
});
