<?php

use App\Enums\Role;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;

it('seeds two demo tenants with working credentials', function () {
    $this->seed();

    expect(Company::count())->toBe(2)
        ->and(User::count())->toBe(6)
        ->and(Expense::withoutGlobalScope('company')->count())->toBeGreaterThanOrEqual(15);

    // every company has exactly one of each role
    Company::all()->each(function (Company $company) {
        expect($company->users()->where('role', Role::Admin)->count())->toBe(1)
            ->and($company->users()->where('role', Role::Manager)->count())->toBe(1)
            ->and($company->users()->where('role', Role::Employee)->count())->toBe(1);
    });

    // the documented demo credentials actually log in
    $this->postJson('/api/login', ['email' => 'admin@acme.test', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('status', 'success');
});
