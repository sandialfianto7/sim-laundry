<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name'       => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:150', 'unique:users,email'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'alamat'     => ['required', 'string', 'min:5', 'max:500'],
            'latitude'   => ['required', 'numeric', 'between:-90,90'],
            'longitude'  => ['required', 'numeric', 'between:-180,180'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('home')
                ->withErrors($validator)
                ->withInput()
                ->with('auth_mode', 'register');
        }

        $validated = $validator->validated();

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'pelanggan',
                'is_aktif' => true,
            ]);

            $user->pelanggan()->create([
                'nama'       => $validated['name'],
                'no_telepon' => $validated['no_telepon'],
                'alamat'     => $validated['alamat'],
                'latitude'   => $validated['latitude'],
                'longitude'  => $validated['longitude'],
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        AuditService::log(
            'registrasi_pelanggan',
            $user,
            "Pelanggan baru mendaftar: {$user->email}",
            null,
            ['role' => 'pelanggan', 'email' => $user->email]
        );

        return redirect()->route('home')
            ->with('success', 'Registrasi berhasil. Lokasi pengantaran Anda sudah tersimpan.');
    }
}
