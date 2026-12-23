<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole();
        }

        return view('auth.login');
    }

    /**
     * Staff sign-in lives on a dedicated route that is not linked from public pages.
     */
    public function showStaffLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole();
        }

        return view('auth.staff-login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        return $this->authenticate($request, 'pelanggan', route('home'), 'login.');
    }

    public function staffLogin(LoginRequest $request): RedirectResponse
    {
        return $this->authenticate(
            $request,
            'staff',
            route('dashboard'),
            'staff-login.'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function authenticate(
        LoginRequest $request,
        string $guard,
        string $fallbackUrl,
        string $throttlePrefix
    ): RedirectResponse {
        // Kunci memakai IP + hash email agar pengguna di balik NAT tidak
        // saling mengunci, sementara brute-force per akun tetap terdeteksi.
        $emailKey = sha1(strtolower((string) $request->input('email', '')));
        $key = $throttlePrefix . $request->ip() . '|' . $emailKey;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        if (! Auth::user()->is_aktif) {
            $this->discardLogin($request);

            throw ValidationException::withMessages([
                'email' => 'Akun Anda telah dinonaktifkan. Hubungi Admin.',
            ]);
        }

        $role = Auth::user()->role;
        $isStaff = in_array($role, ['admin', 'kasir'], true);

        if ($guard === 'staff' && ! $isStaff) {
            $this->discardLogin($request);

            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak memiliki akses panel petugas. Gunakan halaman masuk pelanggan.',
            ]);
        }

        if ($guard === 'pelanggan' && $isStaff) {
            $this->discardLogin($request);

            throw ValidationException::withMessages([
                'email' => 'Silakan masuk melalui panel petugas.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended($fallbackUrl);
    }

    private function discardLogin(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function redirectByRole(): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        return match ($user->role) {
            'admin', 'kasir' => redirect()->route('dashboard'),
            default          => redirect()->route('home'),
        };
    }
}
