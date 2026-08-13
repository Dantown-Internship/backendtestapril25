<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_two_isolated_tenants_and_is_idempotent(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('companies', 2);
        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseCount('expenses', 4);

        $acme = Company::query()->where('email', 'accounts@acme.test')->sole();
        $globex = Company::query()->where('email', 'accounts@globex.test')->sole();
        $admin = User::query()->where('email', 'admin@acme.test')->sole();

        $this->assertSame($acme->id, $admin->company_id);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('password', $admin->password));
        $this->assertSame(2, Expense::query()->where('company_id', $acme->id)->count());
        $this->assertSame(2, Expense::query()->where('company_id', $globex->id)->count());
    }
}
