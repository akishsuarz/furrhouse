<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    // Usage in routes: ->middleware('role:admin,vet')
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // A deactivated account is signed out on its very next request.
        if (!auth()->user()->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'This account has been deactivated. Please contact the clinic administrator.',
            ]);
        }

        if (!in_array(auth()->user()->role, $roles)) {
            abort(403, 'Access denied: your role cannot view this page.');
        }

        return $next($request);
    }
}