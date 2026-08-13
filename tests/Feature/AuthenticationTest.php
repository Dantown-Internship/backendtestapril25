<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_bootstraps_a_company_admin_and_token(): void
    {
        $response = $this->postJson('/api/register', [
            'company_name' => 'Acme Limited',
            'company_email' => 'accounts@acme.test',
            'name' => 'Ada Admin',
            'email' => 'ada@acme.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'device_name' => 'test-suite',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.role', UserRole::Admin->value)
            ->assertJsonPath('data.company.name', 'Acme Limited')
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'company'], 'token']);

        $company = Company::query()->sole();
        $user = User::query()->sole();

        $this->assertSame($company->id, $user->company_id);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_registration_validation_does_not_create_partial_tenant_data(): void
    {
        $this->postJson('/api/register', [
            'company_name' => 'Acme Limited',
            'company_email' => 'not-an-email',
            'name' => 'Ada Admin',
            'email' => 'ada@acme.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'different',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('users', 0);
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
