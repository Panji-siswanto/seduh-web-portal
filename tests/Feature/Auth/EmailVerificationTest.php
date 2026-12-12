<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('catalogue', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_users_are_redirected_to_verification_notice_from_customer_routes(): void
    {
        $user = User::factory()->unverified()->create();

        $protectedRoutes = array_filter([
            '/catalogue',
            '/shop',
            Route::has('cart') ? '/cart' : null,
            Route::has('addresses') ? '/addresses' : null,
            Route::has('checkout') ? '/checkout' : null,
            Route::has('orders.index') ? '/orders' : null,
        ]);

        foreach ($protectedRoutes as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertRedirect(route('verification.notice', absolute: false));
        }

        // Unverified users can still view /profile to fix or re-verify their email
        $this->actingAs($user)
            ->get('/profile')
            ->assertOk();

        // Logging in while unverified redirects directly to /verify-email
        $this->post('/logout');
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_email_can_be_verified_across_devices_and_browsers(): void
    {
        // Case 1: Guest browser (e.g., registered in Incognito, clicked email link in regular Chrome)
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->get($verificationUrl);

        $this->assertGuest();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('login'))
            ->assertSessionHas('verified_email', $user->email);

        // Logging in afterwards goes straight to /catalogue without /verify-email
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('catalogue', absolute: false));
        $this->post('/logout');

        // Case 2: Different user logged in on the browser clicking the email link (e.g., Admin in regular Chrome)
        $otherLoggedInUser = User::factory()->create();
        $secondUnverified = User::factory()->unverified()->create();

        $secondUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $secondUnverified->id, 'hash' => sha1($secondUnverified->email)]
        );

        $this->actingAs($otherLoggedInUser)
            ->get($secondUrl)
            ->assertOk()
            ->assertSee('Email Verified')
            ->assertSee($secondUnverified->email);

        $this->assertTrue($secondUnverified->fresh()->hasVerifiedEmail());
        $this->assertAuthenticatedAs($otherLoggedInUser);
    }
}
