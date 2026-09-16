<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmailVerificationController extends Controller
{
    // Shown after login/registration if the account isn't verified yet.
    public function notice()
    {
        if (Auth::user()->hasVerifiedEmail()) {
            return $this->redirectToDashboard();
        }
        return view('auth.verify_email');
    }

    // The link inside the actual email lands here. Laravel validates the
    // signed URL and hash automatically via the 'signed' middleware.
    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill(); // marks email_verified_at = now()
        return $this->redirectToDashboard()->with('success', 'Email verified! Welcome to Furrhouse.');
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->redirectToDashboard();
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Verification link sent again — check your inbox.');
    }

    protected function redirectToDashboard()
    {
        return redirect()->route(Auth::user()->role . '.dashboard');
    }
}
