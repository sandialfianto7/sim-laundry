<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlamatController extends Controller
{
    public function show(): View
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        // GET tidak boleh membuat data. Baris pelanggan dibuat saat
        // registrasi/login atau ketika alamat benar-benar disimpan (POST).
        $pelanggan = $user->pelanggan ?? new Pelanggan([
            'nama'       => $user->name,
            'no_telepon' => '-',
            'alamat'     => null,
        ]);

        return view('pelanggan-portal.alamat', compact('pelanggan'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'alamat'     => ['required', 'string', 'min:5', 'max:500'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'latitude'   => ['required', 'numeric', 'between:-90,90'],
            'longitude'  => ['required', 'numeric', 'between:-180,180'],
        ]);

        /** @var Pelanggan $pelanggan */
        $pelanggan = auth()->user()->pelanggan;

        if (! $pelanggan) {
            $pelanggan = auth()->user()->pelanggan()->create([
                'nama'       => auth()->user()->name,
                'no_telepon' => '-',
                'alamat'     => null,
            ]);
        }

        $sebelum = $pelanggan->only(['alamat', 'no_telepon', 'latitude', 'longitude']);
        $pelanggan->update($validated);

        AuditService::log(
            'alamat_pelanggan_diperbarui',
            $pelanggan,
            'Pelanggan memperbarui alamat pengantaran.',
            $sebelum,
            $pelanggan->only(['alamat', 'no_telepon', 'latitude', 'longitude'])
        );

        return redirect()->route('pelanggan.dashboard')
            ->with('success', 'Alamat berhasil disimpan.');
    }
}
