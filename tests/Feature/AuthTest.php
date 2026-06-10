<?php

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;

it('registers a company with its admin user and returns a token', function () {
    $response = $this->postJson('/api/register', [
        'company_name' => 'Acme Inc',
        'company_email' => 'ops@acme.test',
        'name' => 'Daniel Odiachi',
        'email' => 'daniel@acme.test',
        'password' => 'secret-pass-123',
        'password_confirmation' => 'secret-pass-123',
    ]);

    $response->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

    expect(Company::count())->toBe(1)
        ->and(User::first()->role)->toBe(Role::Admin)
        ->and(User::first()->company_id)->toBe(Company::first()->id);
});

it('logs a user in with valid credentials', function () {
    $user = User::factory()->create(['password' => 'secret-pass-123']);

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-pass-123'])
        ->assertOk()
        ->assertJsonStructure(['token', 'user']);
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create(['password' => 'secret-pass-123']);

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertUnprocessable();
});
