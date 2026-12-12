<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_route_redirects(): void
    {
        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')
            ->with('google')
            ->once()
            ->andReturn($provider);

        $response = $this->get(route('google.redirect'));

        $response->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_new_user_can_register_via_google_callback(): void
    {
        $googleUser = Mockery::mock(SocialiteUserContract::class);
        $googleUser->shouldReceive('getId')->andReturn('google-id-12345');
        $googleUser->shouldReceive('getName')->andReturn('Test Google User');
        $googleUser->shouldReceive('getEmail')->andReturn('testgoogle@example.com');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/avatar');
        $googleUser->token = 'mock-google-token-xyz';

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('google.callback'));

        $this->assertAuthenticated();
        $response->assertRedirect(route('catalogue', absolute: false));

        $user = User::where('email', 'testgoogle@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('google-id-12345', $user->google_id);
        $this->assertEquals('mock-google-token-xyz', $user->google_token);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_existing_google_user_logs_in_directly(): void
    {
        $existing = User::factory()->create([
            'email' => 'existinggoogle@example.com',
            'google_id' => 'google-id-existing',
            'google_token' => 'old-token',
        ]);

        $googleUser = Mockery::mock(SocialiteUserContract::class);
        $googleUser->shouldReceive('getId')->andReturn('google-id-existing');
        $googleUser->shouldReceive('getName')->andReturn($existing->name);
        $googleUser->shouldReceive('getEmail')->andReturn($existing->email);
        $googleUser->token = 'new-token-456';

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('google.callback'));

        $this->assertAuthenticatedAs($existing);
        $response->assertRedirect(route('catalogue', absolute: false));

        $existing->refresh();
        $this->assertEquals('new-token-456', $existing->google_token);
        $this->assertNotNull($existing->email_verified_at);
    }

    public function test_existing_email_without_google_id_prompts_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'regularuser@example.com',
            'google_id' => null,
        ]);

        $googleUser = Mockery::mock(SocialiteUserContract::class);
        $googleUser->shouldReceive('getId')->andReturn('google-id-new');
        $googleUser->shouldReceive('getName')->andReturn('Regular User');
        $googleUser->shouldReceive('getEmail')->andReturn('regularuser@example.com');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/avatar');
        $googleUser->token = 'token-new';

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('google.callback'));

        $this->assertGuest();
        $response->assertRedirect(route('google.confirm-link'));
        $response->assertSessionHas('pending_google_link');

        // Verify confirm link page renders
        $confirmPage = $this->get(route('google.confirm-link'));
        $confirmPage->assertStatus(200);
        $confirmPage->assertSee('Link Google Account');
    }

    public function test_user_can_confirm_linking_google_account(): void
    {
        $user = User::factory()->create([
            'email' => 'regularuser@example.com',
            'google_id' => null,
            'email_verified_at' => null,
        ]);

        $response = $this->withSession([
            'pending_google_link' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'google_id' => 'linked-google-id',
                'google_token' => 'linked-token',
                'google_avatar' => 'https://example.com/avatar.jpg',
            ],
        ])->post(route('google.confirm-link.submit'));

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('catalogue', absolute: false));
        $this->assertNull(session('pending_google_link'));

        $user->refresh();
        $this->assertEquals('linked-google-id', $user->google_id);
        $this->assertEquals('linked-token', $user->google_token);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasVerifiedEmail());
    }

    public function test_user_can_cancel_linking_google_account(): void
    {
        $response = $this->withSession([
            'pending_google_link' => [
                'user_id' => 1,
                'name' => 'Cancel User',
                'email' => 'cancel@example.com',
                'google_id' => 'cancel-id',
                'google_token' => 'cancel-token',
                'google_avatar' => null,
            ],
        ])->post(route('google.cancel-link'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $this->assertNull(session('pending_google_link'));
    }

    public function test_google_callback_recovers_from_invalid_state_via_stateless(): void
    {
        $googleUser = Mockery::mock(SocialiteUserContract::class);
        $googleUser->shouldReceive('getId')->andReturn('google-id-stateless');
        $googleUser->shouldReceive('getName')->andReturn('Stateless User');
        $googleUser->shouldReceive('getEmail')->andReturn('stateless@example.com');
        $googleUser->shouldReceive('getAvatar')->andReturn(null);
        $googleUser->token = 'stateless-token';

        $provider = Mockery::mock(SocialiteProvider::class);
        $called = false;
        $provider->shouldReceive('user')
            ->twice()
            ->andReturnUsing(function () use ($googleUser, &$called) {
                if (! $called) {
                    $called = true;
                    throw new \Laravel\Socialite\Two\InvalidStateException();
                }

                return $googleUser;
            });

        $provider->shouldReceive('stateless')
            ->once()
            ->andReturnSelf();

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('google.callback'));

        $this->assertAuthenticated();
        $response->assertRedirect(route('catalogue', absolute: false));
    }

    public function test_google_callback_redirects_to_login_on_oauth_failure(): void
    {
        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andThrow(new \Exception('OAuth authorization failed'));

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('google.callback'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }
}
