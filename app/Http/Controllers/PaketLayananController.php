<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaketRequest;
use App\Http\Requests\UpdatePaketRequest;
use App\Models\PaketLayanan;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaketLayananController extends Controller
{
    public function index(): View
    {
        $pakets = PaketLayanan::latest()->paginate(15);
        return view('paket-layanan.index', compact('pakets'));
    }

    public function create(): View
    {
        return view('paket-layanan.create');
    }

    public function store(StorePaketRequest $request): RedirectResponse
    {
        $paket = PaketLayanan::create([
            'nama_paket'     => $request->nama_paket,
            'jenis_satuan'   => $request->jenis_satuan,
            'tarif'          => $request->tarif,
            'estimasi_waktu' => $request->estimasi_waktu,
            'is_aktif'       => $request->boolean('is_aktif', true),
        ]);

        AuditService::log(
            'paket_dibuat',
            $paket,
            "Menambah paket layanan {$paket->nama_paket}",
            null,
            $paket->only(['nama_paket', 'jenis_satuan', 'tarif', 'estimasi_waktu', 'is_aktif'])
        );

        return redirect()->route('paket-layanan.index')
            ->with('success', 'Paket layanan berhasil ditambahkan.');
    }

    public function edit(PaketLayanan $paketLayanan): View
    {
        return view('paket-layanan.edit', compact('paketLayanan'));
    }

    public function update(UpdatePaketRequest $request, PaketLayanan $paketLayanan): RedirectResponse
    {
        $before = $paketLayanan->only(['nama_paket', 'jenis_satuan', 'tarif', 'estimasi_waktu', 'is_aktif']);

        $paketLayanan->update([
            'nama_paket'     => $request->nama_paket,
            'jenis_satuan'   => $request->jenis_satuan,
            'tarif'          => $request->tarif,
            'estimasi_waktu' => $request->estimasi_waktu,
            'is_aktif'       => $request->boolean('is_aktif', $paketLayanan->is_aktif),
        ]);

        AuditService::log(
            'paket_diubah',
            $paketLayanan,
            "Mengubah paket layanan {$paketLayanan->nama_paket}",
            $before,
            $paketLayanan->only(['nama_paket', 'jenis_satuan', 'tarif', 'estimasi_waktu', 'is_aktif'])
        );

        return redirect()->route('paket-layanan.index')
            ->with('success', 'Paket layanan berhasil diperbarui.');
    }

    public function toggleStatus(PaketLayanan $paketLayanan): RedirectResponse
    {
        $before = ['is_aktif' => $paketLayanan->is_aktif];
        $paketLayanan->update(['is_aktif' => ! $paketLayanan->is_aktif]);

        $status = $paketLayanan->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        AuditService::log(
            'paket_status_diubah',
            $paketLayanan,
            "Paket {$paketLayanan->nama_paket} {$status}",
            $before,
            ['is_aktif' => $paketLayanan->is_aktif]
        );

        return redirect()->route('paket-layanan.index')
            ->with('success', "Paket layanan berhasil {$status}.");
    }
}
