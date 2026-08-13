<?php

namespace Tests\Feature;

use App\Enums\Role;

class AuthTest extends ApiTestCase
{
    public function test_login_returns_user_and_token(): void
    {
        $company = $this->createCompany();
        $user = $this->userFor($company, Role::Admin);

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => ['id' => $user->id, 'role' => 'Admin'],
                ],
            ])
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        $company = $this->createCompany();
        $user = $this->userFor($company, Role::Admin);

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'not-the-password',
        ])
            ->assertUnauthorized()
            ->assertJson(['success' => false]);
    }

    public function test_login_validates_required_fields(): void
    {
        $this->postJson('/api/v1/login', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJson(['success' => false])
            ->assertJsonStructure(['errors' => ['email', 'password']]);
    }

    public function test_admin_can_register_a_user_in_their_company(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));

        $this->postJson('/api/v1/register', [
            'name' => 'New Employee',
            'email' => 'new@example.test',
            'password' => 'password',
        ])
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'data' => [
                    'role' => 'Employee',
                    'company_id' => $company->id,
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'new@example.test',
            'company_id' => $company->id,
            'role' => 'Employee',
        ]);

        // company_id can never be forced through the request body
        $this->postJson('/api/v1/register', [
            'name' => 'Hijacker',
            'email' => 'hijack@example.test',
            'password' => 'password',
            'company_id' => 999,
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'hijack@example.test', 'company_id' => $company->id]);
    }

    public function test_manager_cannot_register_users(): void
    {
        $company = $this->createCompany();
        $this->actingAsUser($this->userFor($company, Role::Manager));

        $this->postJson('/api/v1/register', [
            'name' => 'Nope',
            'email' => 'nope@example.test',
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_employee_cannot_register_users(): void
    {
        $company = $this->createCompany();
        $this->actingAsUser($this->userFor($company, Role::Employee));

        $this->postJson('/api/v1/register', [
            'name' => 'Nope',
            'email' => 'nope@example.test',
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_unauthenticated_register_is_rejected(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'Nope',
            'email' => 'nope@example.test',
            'password' => 'password',
        ])->assertUnauthorized();
    }

    public function test_register_validates_role_and_email(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));

        $this->postJson('/api/v1/register', [
            'name' => 'Bad Role',
            'email' => 'bad@example.test',
            'password' => 'password',
            'role' => 'SuperAdmin',
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['role']]);

        $this->postJson('/api/v1/register', [
            'name' => 'Dup',
            'email' => $admin->email,
            'password' => 'password',
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_authenticated_user_endpoint_returns_current_user(): void
    {
        $company = $this->createCompany();
        $user = $this->actingAsUser($this->userFor($company, Role::Manager));

        $this->getJson('/api/v1/user')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['id' => $user->id, 'role' => 'Manager'],
            ]);
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $company = $this->createCompany();
        $user = $this->userFor($company, Role::Admin);

        $token = $user->createToken('api-token')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/logout')
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Logged out.']);

        // Reset the resolved guards so the next request re-resolves the
        // token instead of reusing the cached authenticated user.
        $this->app['auth']->forgetGuards();

        // The revoked token is now rejected.
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/user')
            ->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_requires_authentication(): void
    {
        $this->postJson('/api/v1/logout')->assertUnauthorized();
    }
}
