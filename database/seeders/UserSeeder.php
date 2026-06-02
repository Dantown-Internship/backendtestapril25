<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Acme Corporation users
        User::create([
            'company_id' => 1,
            'name' => 'John Admin',
            'email' => 'john.admin@acme.com',
            'password' => Hash::make('password'),
            'role' => 'Admin',
        ]);

        User::create([
            'company_id' => 1,
            'name' => 'Jane Manager',
            'email' => 'jane.manager@acme.com',
            'password' => Hash::make('password'),
            'role' => 'Manager',
        ]);

        User::create([
            'company_id' => 1,
            'name' => 'Bob Employee',
            'email' => 'bob.employee@acme.com',
            'password' => Hash::make('password'),
            'role' => 'Employee',
        ]);

        // Tech Solutions Inc users
        User::create([
            'company_id' => 2,
            'name' => 'Alice Admin',
            'email' => 'alice.admin@techsolutions.com',
            'password' => Hash::make('password'),
            'role' => 'Admin',
        ]);

        User::create([
            'company_id' => 2,
            'name' => 'Tom Manager',
            'email' => 'tom.manager@techsolutions.com',
            'password' => Hash::make('password'),
            'role' => 'Manager',
        ]);

        User::create([
            'company_id' => 2,
            'name' => 'Sarah Employee',
            'email' => 'sarah.employee@techsolutions.com',
            'password' => Hash::make('password'),
            'role' => 'Employee',
        ]);

        // Business Ventures LLC users
        User::create([
            'company_id' => 3,
            'name' => 'Mike Admin',
            'email' => 'mike.admin@businessventures.com',
            'password' => Hash::make('password'),
            'role' => 'Admin',
        ]);

        User::create([
            'company_id' => 3,
            'name' => 'Lucy Employee',
            'email' => 'lucy.employee@businessventures.com',
            'password' => Hash::make('password'),
            'role' => 'Employee',
        ]);
    }
}
