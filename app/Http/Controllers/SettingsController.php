<?php

namespace App\Http\Controllers;

use App\Notifications\PasswordChangeCode;
use App\Support\MainAdmin;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

// Settings for every account except the main administrator: change the password with a code sent by email.
class SettingsController extends Controller
{
    private const CODE_MINUTES = 10;
    private const MAX_TRIES = 5;
    private const RESEND_SECONDS = 60;

    public function show()
    {
        $user = Auth::user();

        if ($blocked = $this->blocked($user)) {
            return $blocked;
        }

        return view('settings', [
            'layout' => $this->layoutFor($user->role),
            'user' => $user,
            'maskedEmail' => $this->maskEmail($user->email),
            'codeSent' => Cache::has($this->codeKey($user)),
            'canResend' => !Cache::has($this->sentKey($user)),
        ]);
    }

    // Step 1: email a 6-digit code.
    public function sendCode()
    {
        $user = Auth::user();

        if ($blocked = $this->blocked($user)) {
            return $blocked;
        }

        if (Cache::has($this->sentKey($user))) {
            return back()->withErrors(['code' => 'Please wait a minute before asking for another code.']);
        }

        $code = (string) random_int(100000, 999999);

        Cache::put($this->codeKey($user), [
            'hash' => Hash::make($code),
            'tries' => 0,
            'expires_at' => now()->addMinutes(self::CODE_MINUTES)->timestamp,
        ], now()->addMinutes(self::CODE_MINUTES));
        Cache::put($this->sentKey($user), true, now()->addSeconds(self::RESEND_SECONDS));

        try {
            $user->notify(new PasswordChangeCode($code));
        } catch (\Throwable $e) {
            Log::warning('Password code email failed: ' . $e->getMessage());
            Cache::forget($this->codeKey($user));
            Cache::forget($this->sentKey($user));

            return back()->withErrors(['code' => 'We could not send the email right now. Please try again in a few minutes.']);
        }

        return redirect()->route('settings')
            ->with('success', 'We sent a 6-digit code to ' . $this->maskEmail($user->email) . '. It expires in ' . self::CODE_MINUTES . ' minutes.');
    }

    // Step 2: the code and the new password.
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        if ($blocked = $this->blocked($user)) {
            return $blocked;
        }

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'code.required' => 'Enter the 6-digit code from your email.',
            'code.digits' => 'The code is 6 digits.',
            'password.min' => 'The new password must be at least 8 characters.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        $entry = Cache::get($this->codeKey($user));

        if (!$entry) {
            return back()->withErrors(['code' => 'That code has expired. Please ask for a new one.']);
        }

        if ($entry['tries'] >= self::MAX_TRIES) {
            Cache::forget($this->codeKey($user));

            return back()->withErrors(['code' => 'Too many wrong attempts. Please ask for a new code.']);
        }

        if (!Hash::check($data['code'], $entry['hash'])) {
            $entry['tries']++;
            Cache::put($this->codeKey($user), $entry, Carbon::createFromTimestamp($entry['expires_at']));

            return back()->withErrors(['code' => 'That code is not correct.']);
        }

        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Your new password must be different from the current one.']);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        Cache::forget($this->codeKey($user));
        Cache::forget($this->sentKey($user));

        return redirect()->route('settings')->with('success', 'Your password was changed.');
    }

    // The main administrator account has no Settings.
    private function blocked($user)
    {
        if (MainAdmin::is($user)) {
            return redirect()->route('admin.dashboard')
                ->withErrors(['settings' => 'The main administrator account has no Settings page.']);
        }

        return null;
    }

    private function layoutFor(string $role): string
    {
        return match ($role) {
            'client' => 'layouts.client-portal',
            'frontdesk' => 'layouts.frontdesk-portal',
            'admin' => 'layouts.admin-portal',
            default => 'layouts.staff-portal',      // vet and groomer
        };
    }

    private function codeKey($user): string
    {
        return 'pwcode:' . $user->id;
    }

    private function sentKey($user): string
    {
        return 'pwcode-sent:' . $user->id;
    }

    // ab•••••@gmail.com
    private function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($name, 0, min(2, mb_strlen($name)));

        return $visible . str_repeat('•', max(3, mb_strlen($name) - 2)) . '@' . $domain;
    }
}