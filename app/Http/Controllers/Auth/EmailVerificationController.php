<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function notice(Request $request): RedirectResponse|View
    {
        /** @var User $user */
        $user = $request->user();

        return $user->hasVerifiedEmail()
            ? redirect()->intended($user->homeRoute())
            : view('auth.verify-email');
    }

    /**
     * Mark the user's email address as verified (supports same-browser & cross-device links).
     */
    public function verify(Request $request, int $id, string $hash): RedirectResponse|View
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        if (Auth::check() && Auth::id() === $user->id) {
            return redirect()->intended($user->homeRoute().'?verified=1');
        }

        if (Auth::check()) {
            return view('auth.email-verified', [
                'verifiedEmail' => $user->email,
            ]);
        }

        return redirect()->route('login')
            ->with('status', 'Your email address has been verified! You can now log in.')
            ->with('verified_email', $user->email);
    }

    /**
     * Send a new email verification notification.
     */
    public function resend(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended($user->homeRoute());
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
