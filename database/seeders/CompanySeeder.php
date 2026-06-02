<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample companies
        Company::create([
            'name' => 'Acme Corporation',
            'email' => 'admin@acme.com',
        ]);

        Company::create([
            'name' => 'Tech Solutions Inc',
            'email' => 'admin@techsolutions.com',
        ]);

        Company::create([
            'name' => 'Business Ventures LLC',
            'email' => 'admin@businessventures.com',
        ]);
    }
}
