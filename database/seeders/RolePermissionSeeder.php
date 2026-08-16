<?php

namespace Database\Seeders;

use App\PermissionsEnum;
use App\RolesEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'api';

        foreach (RolesEnum::values() as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => $guard]);
        }

        foreach (PermissionsEnum::values() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => $guard]);
        }

        $admin = Role::findByName(RolesEnum::Admin->value, $guard);
        $manager = Role::findByName(RolesEnum::Manager->value, $guard);
        $employee = Role::findByName(RolesEnum::Employee->value, $guard);

        $admin->syncPermissions([
            PermissionsEnum::ViewExpenses->value,
            PermissionsEnum::CreateExpenses->value,
            PermissionsEnum::UpdateExpenses->value,
            PermissionsEnum::DeleteExpenses->value,
            PermissionsEnum::ViewUsers->value,
            PermissionsEnum::CreateUsers->value,
            PermissionsEnum::UpdateUsers->value,
            PermissionsEnum::ViewAuditLogs->value,
        ]);

        $manager->syncPermissions([
            PermissionsEnum::ViewExpenses->value,
            PermissionsEnum::CreateExpenses->value,
            PermissionsEnum::UpdateExpenses->value,
        ]);

        $employee->syncPermissions([
            PermissionsEnum::ViewExpenses->value,
            PermissionsEnum::CreateExpenses->value,
        ]);
    }
}
