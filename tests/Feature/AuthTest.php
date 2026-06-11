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

    $response->assertCreated()
        ->assertJsonStructure(['status', 'message', 'data' => ['token', 'user' => ['uuid', 'name', 'email', 'role']]])
        ->assertJsonMissingPath('data.user.password');

    expect(Company::count())->toBe(1)
        ->and(User::first()->role)->toBe(Role::Admin)
        ->and(User::first()->company_id)->toBe(Company::first()->id);
});

it('logs a user in with valid credentials', function () {
    $user = User::factory()->create(['password' => 'secret-pass-123']);

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-pass-123'])
        ->assertOk()
        ->assertJsonStructure(['status', 'message', 'data' => ['token', 'user']])
        ->assertJsonMissingPath('data.user.password');
});

it('rejects duplicate user email on register', function () {
    User::factory()->create(['email' => 'daniel@acme.test']);

    $this->postJson('/api/register', [
        'company_name' => 'Acme 2',
        'company_email' => 'ops2@acme.test',
        'name' => 'Daniel Odiachi',
        'email' => 'daniel@acme.test',
        'password' => 'secret-pass-123',
        'password_confirmation' => 'secret-pass-123',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('rejects duplicate company email on register', function () {
    Company::factory()->create(['email' => 'ops@acme.test']);

    $this->postJson('/api/register', [
        'company_name' => 'Acme 2',
        'company_email' => 'ops@acme.test',
        'name' => 'Daniel Odiachi',
        'email' => 'daniel2@acme.test',
        'password' => 'secret-pass-123',
        'password_confirmation' => 'secret-pass-123',
    ])->assertUnprocessable()->assertJsonValidationErrors(['company_email']);
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create(['password' => 'secret-pass-123']);

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertUnprocessable()
        ->assertJsonPath('status', 'failed');
});

it('returns a json 401 for unauthenticated requests even without an Accept header', function () {
    // Plain browser-style request (no Accept: application/json): the guest
    // redirect must not fire — there is no login route in an API-only app.
    $this->get('/api/expenses')->assertUnauthorized();
});
