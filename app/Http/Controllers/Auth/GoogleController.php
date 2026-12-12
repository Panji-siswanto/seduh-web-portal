<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;

class GoogleController extends Controller
{
    /**
     * Redirect the user to Google's OAuth page.
     */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the callback from Google.
     */
    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Laravel\Socialite\Two\InvalidStateException $e) {
            try {
                /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
                $driver = Socialite::driver('google');
                $googleUser = $driver->stateless()->user();
            } catch (\Throwable $subException) {
                return redirect()->route('login')->withErrors(['email' => 'Google sign-in session expired. Please try signing in again.']);
            }
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors(['email' => 'Unable to sign in with Google. Please try again.']);
        }

        // 1. Check if user already linked with this google_id
        $userWithGoogle = User::where('google_id', $googleUser->getId())->first();

        if ($userWithGoogle) {
            if (! $userWithGoogle->is_active) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Your account has been deactivated. Please contact Seduh support.',
                ]);
            }

            // User already has this Google account linked, log them in directly
            $userWithGoogle->update([
                'google_token' => $googleUser->token,
                'email_verified_at' => $userWithGoogle->email_verified_at ?? now(),
            ]);

            if (! $userWithGoogle->hasVerifiedEmail()) {
                $userWithGoogle->markEmailAsVerified();
            }

            Auth::login($userWithGoogle);

            return redirect()->intended($userWithGoogle->homeRoute());
        }

        // 2. Check if user exists with the same email (registered via password)
        $existingUser = User::where('email', $googleUser->getEmail())->first();

        if ($existingUser) {
            if (! $existingUser->is_active) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Your account has been deactivated. Please contact Seduh support.',
                ]);
            }

            // Store pending link data in session and prompt user for confirmation
            session([
                'pending_google_link' => [
                    'user_id' => $existingUser->id,
                    'name' => $existingUser->name,
                    'email' => $existingUser->email,
                    'google_id' => $googleUser->getId(),
                    'google_token' => $googleUser->token,
                    'google_avatar' => $googleUser->getAvatar(),
                ],
            ]);

            return redirect()->route('google.confirm-link');
        }

        // 3. Brand new user, create account, assign customer role, and log in
        $newUser = User::create([
            'name' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'google_id' => $googleUser->getId(),
            'google_token' => $googleUser->token,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        if (! $newUser->hasVerifiedEmail()) {
            $newUser->markEmailAsVerified();
        }

        $customerRole = Role::firstOrCreate([
            'name' => 'customer',
            'guard_name' => 'web',
        ]);
        $newUser->assignRole($customerRole);

        Auth::login($newUser);

        return redirect()->intended($newUser->homeRoute());
    }

    /**
     * Show the account linking confirmation screen.
     */
    public function showConfirmLink()
    {
        $pending = session('pending_google_link');

        if (! $pending) {
            return redirect()->route('login');
        }

        return view('auth.confirm-google-link', [
            'pending' => $pending,
        ]);
    }

    /**
     * Confirm linking the Google account to the existing user.
     */
    public function confirmLink(Request $request)
    {
        $pending = session('pending_google_link');

        if (! $pending) {
            return redirect()->route('login');
        }

        $user = User::find($pending['user_id']);

        if (! $user) {
            session()->forget('pending_google_link');

            return redirect()->route('login')->withErrors(['email' => 'User not found.']);
        }

        if (! $user->is_active) {
            session()->forget('pending_google_link');

            return redirect()->route('login')->withErrors([
                'email' => 'Your account has been deactivated. Please contact Seduh support.',
            ]);
        }

        // Link Google ID, update token, and ensure email is verified
        $user->update([
            'google_id' => $pending['google_id'],
            'google_token' => $pending['google_token'],
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        session()->forget('pending_google_link');

        Auth::login($user);

        return redirect()->intended($user->homeRoute());
    }

    /**
     * Cancel the account linking request.
     */
    public function cancelLink()
    {
        session()->forget('pending_google_link');

        return redirect()->route('login')->with('status', 'Google account linking was cancelled.');
    }
}
