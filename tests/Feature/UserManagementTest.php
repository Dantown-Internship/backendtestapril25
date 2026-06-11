<?php

use App\Enums\Role;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lets admins list only their company users', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    User::factory()->count(2)->create(['company_id' => $admin->company_id]);
    User::factory()->create(); // other company

    Sanctum::actingAs($admin);

    $this->getJson('/api/users')
        ->assertOk()
        ->assertJsonCount(3, 'data.users.data')
        ->assertJsonPath('data.users.total', 3);
});

it('searches users by name', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    User::factory()->create(['company_id' => $admin->company_id, 'name' => 'Findable Person']);

    Sanctum::actingAs($admin);

    $this->getJson('/api/users?filter[search]=Findable')
        ->assertOk()
        ->assertJsonCount(1, 'data.users.data')
        ->assertJsonPath('data.users.data.0.name', 'Findable Person');
});

it('forbids non-admins from listing users', function (Role $role) {
    Sanctum::actingAs(User::factory()->create(['role' => $role]));

    $this->getJson('/api/users')->assertForbidden();
})->with([Role::Manager, Role::Employee]);

it('lets admins add a user to their company', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/users', [
        'name' => 'New Hire',
        'email' => 'hire@acme.test',
        'password' => 'secret-pass-123',
        'role' => 'Employee',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.user.name', 'New Hire')
        ->assertJsonMissingPath('data.user.id');

    expect($response->json('data.user.uuid'))->not->toBeNull()
        ->and(User::where('email', 'hire@acme.test')->sole()->company_id)->toBe($admin->company_id);
});

it('lets admins update a user role', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $employee = User::factory()->create(['company_id' => $admin->company_id, 'role' => Role::Employee]);

    Sanctum::actingAs($admin);

    $this->putJson("/api/users/{$employee->uuid}", ['role' => 'Manager'])
        ->assertOk()
        ->assertJsonPath('data.user.role', 'Manager');
});

it('forbids an admin from changing their own role', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    Sanctum::actingAs($admin);

    $this->putJson("/api/users/{$admin->uuid}", ['role' => 'Employee'])->assertForbidden();

    expect($admin->fresh()->role)->toBe(Role::Admin);
});

it('filters users by exact role', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    User::factory()->create(['company_id' => $admin->company_id, 'role' => Role::Manager]);
    User::factory()->create(['company_id' => $admin->company_id, 'role' => Role::Employee]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/users?filter[role]=Manager')
        ->assertOk()
        ->assertJsonCount(1, 'data.users.data')
        ->assertJsonPath('data.users.data.0.role', 'Manager');
});

it('returns 404 when an admin targets a user from another company', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $foreign = User::factory()->create();

    Sanctum::actingAs($admin);

    $this->putJson("/api/users/{$foreign->uuid}", ['role' => 'Manager'])->assertNotFound();
});

it('forbids managers from adding users', function () {
    Sanctum::actingAs(User::factory()->create(['role' => Role::Manager]));

    $this->postJson('/api/users', [
        'name' => 'X', 'email' => 'x@x.test', 'password' => 'secret-pass-123', 'role' => 'Employee',
    ])->assertForbidden();
});

it('rejects an invalid role value', function () {
    Sanctum::actingAs(User::factory()->create(['role' => Role::Admin]));

    $this->postJson('/api/users', [
        'name' => 'X', 'email' => 'x2@x.test', 'password' => 'secret-pass-123', 'role' => 'Superuser',
    ])->assertUnprocessable()->assertJsonValidationErrors(['role']);
});
