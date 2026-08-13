<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function createCompany(array $attributes = []): Company
    {
        return Company::factory()->create($attributes);
    }

    protected function userFor(Company $company, Role $role = Role::Employee, array $attributes = []): User
    {
        $factory = User::factory()->for($company);

        return match ($role) {
            Role::Admin => $factory->admin()->create($attributes),
            Role::Manager => $factory->manager()->create($attributes),
            Role::Employee => $factory->create($attributes),
        };
    }

    protected function actingAsUser(User $user): User
    {
        Sanctum::actingAs($user);

        return $user;
    }

    protected function assertSuccessEnvelope(TestResponse $response, int $status = 200): TestResponse
    {
        return $response->assertStatus($status)->assertJson(['success' => true]);
    }
}
