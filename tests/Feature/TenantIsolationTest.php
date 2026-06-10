<?php

use App\Models\Company;
use Illuminate\Database\Eloquent\Relations\HasMany;

it('creates a company with users relationship', function () {
    $company = Company::factory()->create(['name' => 'Acme Inc', 'email' => 'ops@acme.test']);

    // Note: asserts the relation is defined rather than querying it, because
    // users.company_id is only added in Task 2 (querying would hit a missing column).
    expect($company->name)->toBe('Acme Inc')
        ->and($company->users())->toBeInstanceOf(HasMany::class);
});
