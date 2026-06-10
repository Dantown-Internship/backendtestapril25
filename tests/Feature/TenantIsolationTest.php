<?php

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;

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
