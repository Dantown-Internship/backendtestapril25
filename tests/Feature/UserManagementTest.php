<?php

namespace Tests\Feature;

use App\Enums\Role;

class UserManagementTest extends ApiTestCase
{
    public function test_admin_can_list_company_users(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));

        $this->userFor($company, Role::Manager);
        $this->userFor($company);

        $response = $this->getJson('/api/v1/users')->assertOk();

        $this->assertSame(3, $response->json('meta.total'));
        $this->assertNotNull($response->json('links.first'));
    }

    public function test_admin_can_create_a_user_in_their_company(): void
    {
        $company = $this->createCompany();
        $this->actingAsUser($this->userFor($company, Role::Admin));

        $this->postJson('/api/v1/users', [
            'name' => 'New Manager',
            'email' => 'newmanager@example.test',
            'password' => 'password',
            'role' => 'Manager',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'Manager')
            ->assertJsonPath('data.company_id', $company->id);

        $this->assertDatabaseHas('users', [
            'email' => 'newmanager@example.test',
            'company_id' => $company->id,
            'role' => 'Manager',
        ]);
    }

    public function test_admin_can_update_a_users_role(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $employee = $this->userFor($company);

        $this->putJson("/api/v1/users/{$employee->id}", ['role' => 'Manager'])
            ->assertOk()
            ->assertJsonPath('data.role', 'Manager');

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'role' => 'Manager']);
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));

        $this->putJson("/api/v1/users/{$admin->id}", ['role' => 'Manager'])
            ->assertForbidden()
            ->assertJson(['success' => false, 'message' => 'You cannot change your own role.']);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'Admin']);
    }

    public function test_invalid_role_value_is_rejected(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $employee = $this->userFor($company);

        $this->putJson("/api/v1/users/{$employee->id}", ['role' => 'SuperAdmin'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['role']]);
    }

    public function test_manager_can_list_company_users(): void
    {
        $company = $this->createCompany();
        $manager = $this->actingAsUser($this->userFor($company, Role::Manager));

        $this->userFor($company, Role::Admin);
        $this->userFor($company);

        $response = $this->getJson('/api/v1/users')->assertOk();

        $this->assertSame(3, $response->json('meta.total'));
    }

    public function test_manager_can_create_users_with_employee_or_manager_role(): void
    {
        $company = $this->createCompany();
        $this->actingAsUser($this->userFor($company, Role::Manager));

        $this->postJson('/api/v1/users', [
            'name' => 'New Employee',
            'email' => 'newemp@example.test',
            'password' => 'password',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'Employee');

        $this->postJson('/api/v1/users', [
            'name' => 'New Manager',
            'email' => 'newmgr@example.test',
            'password' => 'password',
            'role' => 'Manager',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'Manager');
    }

    public function test_manager_cannot_create_admin_users(): void
    {
        $company = $this->createCompany();
        $this->actingAsUser($this->userFor($company, Role::Manager));

        $this->postJson('/api/v1/users', [
            'name' => 'Sneaky Admin',
            'email' => 'sneaky@example.test',
            'password' => 'password',
            'role' => 'Admin',
        ])
            ->assertForbidden()
            ->assertJson(['message' => 'Managers cannot create Admin users.']);

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.test']);
    }

    public function test_manager_cannot_update_roles_or_delete_users(): void
    {
        $company = $this->createCompany();
        $manager = $this->actingAsUser($this->userFor($company, Role::Manager));
        $employee = $this->userFor($company);

        $this->putJson("/api/v1/users/{$employee->id}", ['role' => 'Admin'])->assertForbidden();
        $this->deleteJson("/api/v1/users/{$employee->id}")->assertForbidden();
    }

    public function test_employee_cannot_access_user_endpoints(): void
    {
        $company = $this->createCompany();
        $employee = $this->actingAsUser($this->userFor($company));

        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/users', [
            'name' => 'Nope',
            'email' => 'nope@example.test',
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_admin_cannot_manage_users_of_another_company(): void
    {
        $acme = $this->createCompany();
        $globex = $this->createCompany();
        $this->actingAsUser($this->userFor($acme, Role::Admin));

        $foreignUser = $this->userFor($globex, Role::Manager);

        $this->putJson("/api/v1/users/{$foreignUser->id}", ['role' => 'Employee'])
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $foreignUser->id, 'role' => 'Manager']);
    }

    public function test_unauthenticated_user_access_is_rejected(): void
    {
        $this->getJson('/api/v1/users')->assertUnauthorized();
    }

    public function test_admin_can_soft_delete_a_user(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $employee = $this->userFor($company);

        $this->deleteJson("/api/v1/users/{$employee->id}")
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'User deleted.']);

        $this->assertSoftDeleted('users', ['id' => $employee->id]);

        // Deleted user is excluded from the company listing.
        $response = $this->getJson('/api/v1/users')->assertOk();
        $this->assertNotContains($employee->id, collect($response->json('data'))->pluck('id'));
    }

    public function test_deleted_user_can_no_longer_login(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));
        $employee = $this->userFor($company);

        $this->deleteJson("/api/v1/users/{$employee->id}")->assertOk();

        $this->postJson('/api/v1/login', [
            'email' => $employee->email,
            'password' => 'password',
        ])->assertUnauthorized();
    }

    public function test_deleted_users_email_can_be_reused(): void
    {
        $company = $this->createCompany();
        $this->actingAsUser($this->userFor($company, Role::Admin));
        $employee = $this->userFor($company);

        $this->deleteJson("/api/v1/users/{$employee->id}")->assertOk();

        $this->postJson('/api/v1/users', [
            'name' => 'Replacement',
            'email' => $employee->email,
            'password' => 'password',
        ])->assertCreated();
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $company = $this->createCompany();
        $admin = $this->actingAsUser($this->userFor($company, Role::Admin));

        $this->deleteJson("/api/v1/users/{$admin->id}")
            ->assertForbidden()
            ->assertJson(['message' => 'You cannot delete your own account.']);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }

    public function test_admin_cannot_delete_another_company_user(): void
    {
        $acme = $this->createCompany();
        $globex = $this->createCompany();
        $this->actingAsUser($this->userFor($acme, Role::Admin));

        $foreignUser = $this->userFor($globex);

        $this->deleteJson("/api/v1/users/{$foreignUser->id}")->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $foreignUser->id, 'deleted_at' => null]);
    }
}
