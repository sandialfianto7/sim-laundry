<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $loginRoute = in_array('pelanggan', $roles, true) ? 'login' : 'staff.login';

        if (! auth()->check()) {
            return redirect()->route($loginRoute)->with('url.intended', $request->fullUrl());
        }

        $user = auth()->user();

        if (! $user->is_aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($loginRoute)
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin.']);
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
