<?php

use App\Models\Company;
use App\Models\User;

it('logs in a user and returns a sanctum token', function () {
    $company = Company::factory()->create();
    $user = User::factory()->admin()->for($company)->create([
        'email' => 'admin@example.com',
        'password' => 'password',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'company_id', 'role']]);

    expect($response->json('token'))->toBeString()->not->toBeEmpty();
});

it('allows only admins to register users within their company', function () {
    $company = Company::factory()->create();
    $admin = User::factory()->admin()->for($company)->create();
    $manager = User::factory()->manager()->for($company)->create();

    $this->actingAs($manager, 'sanctum')->postJson('/api/register', [
        'name' => 'Blocked User',
        'email' => 'blocked@example.com',
        'password' => 'password',
    ])->assertForbidden();

    $this->actingAs($admin, 'sanctum')->postJson('/api/register', [
        'name' => 'New Employee',
        'email' => 'employee@example.com',
        'password' => 'password',
        'role' => 'Employee',
    ])->assertCreated()
        ->assertJsonPath('user.company_id', $company->id)
        ->assertJsonPath('user.role', 'Employee');
});
