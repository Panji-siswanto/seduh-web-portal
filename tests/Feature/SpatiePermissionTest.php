<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SpatiePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_be_assigned_a_role(): void
    {
        $role = Role::create(['name' => 'customer']);
        $user = User::factory()->create();

        $user->assignRole('customer');

        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_user_can_have_direct_permissions(): void
    {
        $permission = Permission::create(['name' => 'create orders']);
        $user = User::factory()->create();

        $user->givePermissionTo('create orders');

        $this->assertTrue($user->hasPermissionTo('create orders'));
    }

    public function test_user_inherits_permissions_from_role(): void
    {
        $role = Role::create(['name' => 'admin']);
        $permission = Permission::create(['name' => 'manage inventory']);
        $role->givePermissionTo($permission);

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->assertTrue($user->hasPermissionTo('manage inventory'));
    }
}
