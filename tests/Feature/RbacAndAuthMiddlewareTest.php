<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacAndAuthMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_permission_seeder_is_idempotent(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(RoleAndPermissionSeeder::class);

        $this->assertSame(3, Role::count());
        $this->assertSame(11, Permission::count());
        $this->assertTrue(Role::where('name', 'admin')->exists());
        $this->assertTrue(Role::where('name', 'manager')->exists());
        $this->assertTrue(Role::where('name', 'customer')->exists());
    }

    public function test_admin_manager_and_customer_permission_boundaries(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $manager = User::factory()->create();
        $manager->assignRole('manager');

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        foreach (RoleAndPermissionSeeder::ADMIN_PERMISSIONS as $permission) {
            $this->assertTrue($admin->can($permission), "Admin should have {$permission}");
            $this->assertFalse($manager->can($permission), "Manager must not have {$permission}");
            $this->assertFalse($customer->can($permission), "Customer must not have {$permission}");
        }

        foreach (RoleAndPermissionSeeder::OPERATIONS_PERMISSIONS as $permission) {
            $this->assertTrue($admin->can($permission), "Admin should inherit {$permission}");
            $this->assertTrue($manager->can($permission), "Manager should have {$permission}");
            $this->assertFalse($customer->can($permission), "Customer must not have {$permission}");
        }
    }

    public function test_dashboard_route_enforces_staff_role_middleware(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $manager = User::factory()->create();
        $manager->assignRole('manager');

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($manager)->get('/dashboard')->assertOk();
        $this->actingAs($customer)->get('/dashboard')->assertForbidden();
    }

    public function test_permission_and_role_or_permission_middleware_aliases_work(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        Route::middleware(['web', 'auth', 'permission:manage-cms'])
            ->get('/_test/cms-only', fn () => response('ok'));

        Route::middleware(['web', 'auth', 'role_or_permission:admin|manage-orders'])
            ->get('/_test/orders-or-admin', fn () => response('ok'));

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $manager = User::factory()->create();
        $manager->assignRole('manager');

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($admin)->get('/_test/cms-only')->assertOk();
        $this->actingAs($manager)->get('/_test/cms-only')->assertForbidden();
        $this->actingAs($customer)->get('/_test/cms-only')->assertForbidden();

        $this->actingAs($admin)->get('/_test/orders-or-admin')->assertOk();
        $this->actingAs($manager)->get('/_test/orders-or-admin')->assertOk();
        $this->actingAs($customer)->get('/_test/orders-or-admin')->assertForbidden();
    }

    public function test_role_aware_post_login_redirects_for_admin_manager_and_customer(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->post('/logout');

        $manager = User::factory()->create();
        $manager->assignRole('manager');

        $this->post('/login', ['email' => $manager->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->post('/logout');

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect(route('catalogue', absolute: false));
    }

    public function test_new_password_and_google_signups_receive_customer_role(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $this->post('/register', [
            'name' => 'New Password Customer',
            'email' => 'pw-customer@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('verification.notice', absolute: false));

        $pwUser = User::where('email', 'pw-customer@example.com')->firstOrFail();
        $this->assertFalse($pwUser->hasVerifiedEmail());
        $this->assertTrue($pwUser->hasRole('customer'));
        $this->post('/logout');

        $googleUser = Mockery::mock(SocialiteUserContract::class);
        $googleUser->shouldReceive('getId')->andReturn('google-new-customer-id');
        $googleUser->shouldReceive('getName')->andReturn('New Google Customer');
        $googleUser->shouldReceive('getEmail')->andReturn('google-customer@example.com');
        $googleUser->shouldReceive('getAvatar')->andReturn(null);
        $googleUser->token = 'google-token-abc';

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('google.callback'))
            ->assertRedirect(route('catalogue', absolute: false));

        $oauthUser = User::where('email', 'google-customer@example.com')->firstOrFail();
        $this->assertTrue($oauthUser->hasRole('customer'));
    }

    public function test_deactivated_user_cannot_login_with_password_or_google(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $inactive = User::factory()->inactive()->create([
            'google_id' => 'inactive-google-id',
        ]);
        $inactive->assignRole('customer');

        $passwordResponse = $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ]);
        $this->assertGuest();
        $passwordResponse->assertSessionHasErrors('email');

        $googleUser = Mockery::mock(SocialiteUserContract::class);
        $googleUser->shouldReceive('getId')->andReturn('inactive-google-id');
        $googleUser->shouldReceive('getName')->andReturn($inactive->name);
        $googleUser->shouldReceive('getEmail')->andReturn($inactive->email);
        $googleUser->token = 'token-denied';

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $googleResponse = $this->get(route('google.callback'));
        $this->assertGuest();
        $googleResponse->assertRedirect(route('login'));
        $googleResponse->assertSessionHasErrors('email');
    }

    public function test_active_session_is_terminated_when_user_is_deactivated(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('customer');

        $this->actingAs($user)->get('/catalogue')->assertOk();

        $user->update(['is_active' => false]);

        $response = $this->actingAs($user->fresh())->get('/catalogue');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }
}
