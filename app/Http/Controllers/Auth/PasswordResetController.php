<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    // Step 1: show the "enter your email" form.
    public function showForgotForm()
    {
        return view('auth.forgot_password');
    }

    // Step 1 submit -> Step 2: Laravel generates a signed token, saves it
    // to password_reset_tokens, and emails a real reset link via the
    // configured mailer (see .env MAIL_* settings).
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        // Always show the "check your email" screen either way - this is
        // intentional: confirming whether an email exists in our system
        // would let someone enumerate registered accounts. The real
        // outcome (sent or not) only shows up in Laravel's log if the
        // email isn't registered.
        return back()->with(['sent' => true, 'email' => $request->email]);
    }

    // Step 3: the link from the email lands here.
    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset_password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Password reset successfully. You can now log in.');
        }

        return back()->withErrors(['email' => 'This reset link is invalid or has expired. Please request a new one.']);
    }
}
