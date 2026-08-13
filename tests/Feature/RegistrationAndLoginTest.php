<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationAndLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_a_company_and_its_first_admin(): void
    {
        $response = $this->postJson('/api/register', [
            'company_name' => 'Acme Inc',
            'company_email' => 'billing@acme.test',
            'name' => 'Jane Admin',
            'email' => 'jane@acme.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertCreated()->assertJsonStructure(['user', 'token']);

        $this->assertDatabaseHas('companies', ['email' => 'billing@acme.test']);
        $this->assertDatabaseHas('users', ['email' => 'jane@acme.test', 'role' => 'Admin']);
    }

    public function test_login_returns_a_token(): void
    {
        $company = Company::factory()->create();
        User::factory()->for($company)->admin()->create([
            'email' => 'jane@acme.test',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'jane@acme.test',
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['user', 'token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $company = Company::factory()->create();
        User::factory()->for($company)->admin()->create(['email' => 'jane@acme.test']);

        $response = $this->postJson('/api/login', [
            'email' => 'jane@acme.test',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable();
    }
}
