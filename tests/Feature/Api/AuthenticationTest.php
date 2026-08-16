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

it('registers a company with its first admin and returns a sanctum token', function () {
    $response = $this->postJson('/api/register', [
        'company' => [
            'name' => 'Acme Limited',
            'email' => 'billing@acme.test',
        ],
        'admin' => [
            'name' => 'Acme Admin',
            'email' => 'admin@acme.test',
            'password' => 'password',
        ],
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('message', 'Company registered successfully.')
        ->assertJsonPath('company.name', 'Acme Limited')
        ->assertJsonPath('user.email', 'admin@acme.test')
        ->assertJsonPath('user.role', 'Admin')
        ->assertJsonStructure(['token', 'company' => ['id', 'name', 'email'], 'user' => ['id', 'company_id', 'role']]);

    expect($response->json('token'))->toBeString()->not->toBeEmpty();

    $this->assertDatabaseHas('companies', [
        'name' => 'Acme Limited',
        'email' => 'billing@acme.test',
    ]);

    $this->assertDatabaseHas('users', [
        'company_id' => $response->json('company.id'),
        'email' => 'admin@acme.test',
        'role' => 'Admin',
    ]);
});
