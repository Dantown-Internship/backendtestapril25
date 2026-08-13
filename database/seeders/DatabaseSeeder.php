<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a couple of demo companies so RBAC and tenant isolation are easy
     * to poke at manually. All users share the password "password".
     */
    public function run(): void
    {
        $acme = Company::factory()
            ->has(User::factory()->admin()->state(['name' => 'Acme Admin', 'email' => 'admin@acme.test']), 'users')
            ->has(User::factory()->manager()->state(['name' => 'Acme Manager', 'email' => 'manager@acme.test']), 'users')
            ->has(User::factory()->state(['name' => 'Acme Employee', 'email' => 'employee@acme.test']), 'users')
            ->create(['name' => 'Acme Inc', 'email' => 'billing@acme.test']);

        Expense::factory(15)->for($acme)->recycle($acme->users)->create();

        $globex = Company::factory()
            ->has(User::factory()->admin()->state(['name' => 'Globex Admin', 'email' => 'admin@globex.test']), 'users')
            ->create(['name' => 'Globex Corp', 'email' => 'billing@globex.test']);

        Expense::factory(5)->for($globex)->recycle($globex->users)->create();
    }
}
