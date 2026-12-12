<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public const ADMIN_PERMISSIONS = [
        'manage-cms',
        'manage-catalogue',
        'manage-users-roles',
    ];

    public const OPERATIONS_PERMISSIONS = [
        'manage-inventory',
        'manage-suppliers-restocks',
        'manage-orders',
        'manage-shipments',
        'view-sales-reports',
        'manage-vouchers',
        'manage-contact-inbox',
        'moderate-reviews',
    ];

    /**
     * Seed the locked 3-role Spatie RBAC matrix idempotently.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $allPermissions = [
            ...self::ADMIN_PERMISSIONS,
            ...self::OPERATIONS_PERMISSIONS,
        ];

        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);
        $adminRole->syncPermissions($allPermissions);

        $managerRole = Role::firstOrCreate([
            'name' => 'manager',
            'guard_name' => 'web',
        ]);
        $managerRole->syncPermissions(self::OPERATIONS_PERMISSIONS);

        $customerRole = Role::firstOrCreate([
            'name' => 'customer',
            'guard_name' => 'web',
        ]);
        $customerRole->syncPermissions([]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
