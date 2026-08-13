<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_requires_authentication(): void
    {
        $this->postJson('/api/register', [
            'name' => 'New Employee',
            'email' => 'employee@example.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => UserRole::Employee->value,
        ])->assertUnauthorized();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_only_admins_can_register_users(): void
    {
        foreach ([UserRole::Manager, UserRole::Employee] as $role) {
            $actor = User::factory()->create(['role' => $role]);
            Sanctum::actingAs($actor);

            $this->postJson('/api/register', [
                'name' => 'New Employee',
                'email' => fake()->unique()->safeEmail(),
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'role' => UserRole::Employee->value,
            ])->assertForbidden();

            $this->app['auth']->forgetGuards();
        }
    }

    public function test_admin_can_register_managers_and_employees_only_in_their_company(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        foreach ([UserRole::Manager, UserRole::Employee] as $role) {
            $email = strtolower($role->value).'@example.test';
            $response = $this->postJson('/api/register', [
                'name' => "New {$role->value}",
                'email' => $email,
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'role' => $role->value,
            ])
                ->assertCreated()
                ->assertJsonPath('data.company.id', $admin->company_id)
                ->assertJsonPath('data.role', $role->value)
                ->assertJsonMissingPath('token');

            $user = User::query()->findOrFail($response->json('data.id'));

            $this->assertSame($admin->company_id, $user->company_id);
            $this->assertTrue(Hash::check('StrongPass123!', $user->password));
        }

        $this->assertDatabaseCount('companies', 1);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_registration_rejects_admin_role_and_forged_company_id(): void
    {
        $admin = User::factory()->admin()->create();
        $otherCompanyId = User::factory()->create()->company_id;
        Sanctum::actingAs($admin);

        $this->postJson('/api/register', [
            'company_id' => $otherCompanyId,
            'name' => 'Forged Admin',
            'email' => 'forged@example.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => UserRole::Admin->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id', 'role']);

        $this->assertDatabaseMissing('users', ['email' => 'forged@example.test']);
    }

    public function test_user_can_login_access_their_profile_and_logout(): void
    {
        $user = User::factory()->admin()->create([
            'password' => 'StrongPass123!',
        ]);

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'StrongPass123!',
        ])->assertOk();

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.company.id', $user->company_id);

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_invalid_credentials_return_a_generic_validation_error(): void
    {
        User::factory()->create([
            'email' => 'employee@acme.test',
            'password' => 'StrongPass123!',
        ]);

        $this->postJson('/api/login', [
            'email' => 'employee@acme.test',
            'password' => 'wrong-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
