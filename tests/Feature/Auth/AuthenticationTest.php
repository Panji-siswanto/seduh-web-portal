<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('catalogue', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_google_only_user_receives_helpful_hint_on_password_login_and_register(): void
    {
        User::factory()->create([
            'email' => 'googleonly@example.com',
            'google_id' => 'google-only-123',
            'password' => null,
            'is_active' => true,
        ]);

        $loginResponse = $this->post('/login', [
            'email' => 'googleonly@example.com',
            'password' => 'some-password',
        ]);

        $this->assertGuest();
        $loginResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Sign in with Google',
            session('errors')->first('email')
        );

        $registerResponse = $this->post('/register', [
            'name' => 'Google User',
            'email' => 'googleonly@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertGuest();
        $registerResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Google',
            session('errors')->first('email')
        );
    }
}
