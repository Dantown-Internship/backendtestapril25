<?php

use App\Models\Company;
use App\Models\User;

it('allows admins to manage users only inside their company', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $admin = User::factory()->admin()->for($company)->create();
    $employee = User::factory()->employee()->for($company)->create();
    $outsideUser = User::factory()->employee()->for($otherCompany)->create();

    $this->actingAs($employee, 'sanctum')->getJson('/api/users')->assertForbidden();

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/users')
        ->assertOk()
        ->assertJsonFragment(['id' => $employee->id])
        ->assertJsonMissing(['id' => $outsideUser->id]);

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/users', [
            'name' => 'Managed User',
            'email' => 'managed@example.com',
            'password' => 'password',
            'role' => 'Manager',
        ])->assertCreated()
        ->assertJsonPath('user.company_id', $company->id)
        ->assertJsonPath('user.role', 'Manager');

    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/users/{$outsideUser->id}", ['role' => 'Manager'])
        ->assertNotFound();

    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/users/{$employee->id}", ['role' => 'Manager'])
        ->assertOk()
        ->assertJsonPath('user.role', 'Manager');
});
