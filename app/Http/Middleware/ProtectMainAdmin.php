<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\MainAdmin;
use Closure;
use Illuminate\Http\Request;

// Used on the User Management routes that deactivate an account or change its password.
// Nobody (not even the main admin) can do that to the main administrator account here.
class ProtectMainAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $target = $request->route('user');

        if (!($target instanceof User)) {
            $target = User::find($target);
        }

        if (MainAdmin::is($target)) {
            return back()->withErrors([
                'user' => 'The main administrator account is protected. It cannot be deactivated, and its password cannot be changed here.',
            ]);
        }

        return $next($request);
    }
}