<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateTenantAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_provisions_the_initial_company_admin_atomically(): void
    {
        $this->artisan('tenant:create-admin', [
            '--company-name' => 'Example Limited',
            '--company-email' => 'accounts@example.test',
            '--admin-name' => 'Example Admin',
            '--admin-email' => 'admin@example.test',
        ])
            ->expectsQuestion('Admin password', 'StrongPass123!')
            ->expectsQuestion('Confirm Admin password', 'StrongPass123!')
            ->expectsOutput('Created Example Limited with Admin admin@example.test.')
            ->assertSuccessful();

        $user = User::query()->with('company')->sole();

        $this->assertSame('Example Limited', $user->company->name);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));
    }

    public function test_command_validation_does_not_create_partial_tenant_data(): void
    {
        $this->artisan('tenant:create-admin', [
            '--company-name' => 'Example Limited',
            '--company-email' => 'not-an-email',
            '--admin-name' => 'Example Admin',
            '--admin-email' => 'admin@example.test',
        ])
            ->expectsQuestion('Admin password', 'short')
            ->expectsQuestion('Confirm Admin password', 'different')
            ->assertFailed();

        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('users', 0);
    }
}
