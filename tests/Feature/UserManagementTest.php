<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_management_requires_authentication(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
        $this->postJson('/api/users')->assertUnauthorized();
        $this->putJson('/api/users/1')->assertUnauthorized();
    }

    public function test_managers_and_employees_cannot_manage_users(): void
    {
        foreach ([UserRole::Manager, UserRole::Employee] as $role) {
            $actor = User::factory()->create(['role' => $role]);
            Sanctum::actingAs($actor);

            $this->getJson('/api/users')->assertForbidden();
            $this->postJson('/api/users', [
                'name' => 'New User',
                'email' => fake()->unique()->safeEmail(),
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'role' => UserRole::Employee->value,
            ])->assertForbidden();
            $this->putJson("/api/users/{$actor->id}", [
                'role' => UserRole::Admin->value,
            ])->assertForbidden();

            $this->app['auth']->forgetGuards();
        }
    }

    public function test_admin_lists_only_users_from_their_company(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $colleague = User::factory()->manager()->create(['company_id' => $company->id]);
        $outsider = User::factory()->create();

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($admin->id));
        $this->assertTrue($ids->contains($colleague->id));
        $this->assertFalse($ids->contains($outsider->id));
    }

    public function test_admin_creates_a_user_in_their_own_company(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/users', [
            'name' => 'Mary Manager',
            'email' => 'mary@example.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => UserRole::Manager->value,
        ])
            ->assertCreated()
            ->assertJsonPath('data.company.id', $admin->company_id)
            ->assertJsonPath('data.role', UserRole::Manager->value);

        $user = User::query()->findOrFail($response->json('data.id'));

        $this->assertSame($admin->company_id, $user->company_id);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));
    }

    public function test_company_id_cannot_be_supplied_when_creating_or_updating_users(): void
    {
        $admin = User::factory()->admin()->create();
        $otherCompany = Company::factory()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/users', [
            'company_id' => $otherCompany->id,
            'name' => 'Forged User',
            'email' => 'forged@example.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => UserRole::Employee->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');

        $this->putJson("/api/users/{$admin->id}", [
            'company_id' => $otherCompany->id,
            'role' => UserRole::Admin->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');
    }

    public function test_admin_cannot_view_or_update_a_user_from_another_company(): void
    {
        $admin = User::factory()->admin()->create();
        $outsider = User::factory()->manager()->create();
        Sanctum::actingAs($admin);

        $this->putJson("/api/users/{$outsider->id}", [
            'role' => UserRole::Employee->value,
        ])->assertNotFound();

        $this->assertSame(UserRole::Manager, $outsider->fresh()->role);
    }

    public function test_admin_can_update_a_company_users_role(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $employee = User::factory()->create(['company_id' => $company->id]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/users/{$employee->id}", [
            'role' => UserRole::Manager->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.role', UserRole::Manager->value);

        $this->assertSame(UserRole::Manager, $employee->fresh()->role);
    }

    public function test_the_only_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->putJson("/api/users/{$admin->id}", [
            'role' => UserRole::Manager->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
    }

    public function test_an_admin_can_be_demoted_when_another_admin_remains(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $otherAdmin = User::factory()->admin()->create(['company_id' => $company->id]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/users/{$otherAdmin->id}", [
            'role' => UserRole::Manager->value,
        ])->assertOk();

        $this->assertSame(UserRole::Manager, $otherAdmin->fresh()->role);
        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
    }
}
