<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateTenantAdmin extends Command
{
    protected $signature = 'tenant:create-admin
                            {--company-name= : Company name}
                            {--company-email= : Unique company email}
                            {--admin-name= : Initial Admin name}
                            {--admin-email= : Unique Admin email}';

    protected $description = 'Securely provision a company and its initial Admin';

    public function handle(): int
    {
        $input = [
            'company_name' => $this->option('company-name') ?: $this->ask('Company name'),
            'company_email' => $this->option('company-email') ?: $this->ask('Company email'),
            'name' => $this->option('admin-name') ?: $this->ask('Admin name'),
            'email' => $this->option('admin-email') ?: $this->ask('Admin email'),
            'password' => $this->secret('Admin password'),
            'password_confirmation' => $this->secret('Confirm Admin password'),
        ];
        $validator = Validator::make($input, [
            'company_name' => ['required', 'string', 'max:255'],
            'company_email' => ['required', 'email', 'max:255', 'unique:companies,email'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $validated = $validator->validated();
        $user = DB::transaction(function () use ($validated): User {
            $company = Company::query()->create([
                'name' => $validated['company_name'],
                'email' => $validated['company_email'],
            ]);

            return $company->users()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => UserRole::Admin,
            ]);
        });

        $this->info("Created {$user->company->name} with Admin {$user->email}.");

        return self::SUCCESS;
    }
}
