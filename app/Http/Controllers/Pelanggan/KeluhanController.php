<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKeluhanRequest;
use App\Models\Keluhan;
use App\Models\TransaksiLaundry;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KeluhanController extends Controller
{
    public function index(): View
    {
        $pelanggan = auth()->user()->pelanggan;

        $keluhans = Keluhan::whereHas('transaksiLaundry', function ($q) use ($pelanggan) {
            $q->where('pelanggan_id', $pelanggan?->id);
        })->with('transaksiLaundry')->latest()->paginate(15);

        return view('pelanggan-portal.keluhan.index', compact('keluhans'));
    }

    public function store(StoreKeluhanRequest $request, TransaksiLaundry $transaksi): RedirectResponse
    {
        $this->authorize('create', [Keluhan::class, $transaksi]);

        $keluhan = Keluhan::create([
            'transaksi_id'    => $transaksi->id,
            'isi_keluhan'     => $request->isi_keluhan,
            'status'          => 'diajukan',
            'tanggal_keluhan' => now(),
        ]);

        AuditService::log(
            'keluhan_diajukan',
            $keluhan,
            'Pelanggan mengajukan keluhan.',
            null,
            ['transaksi_id' => $transaksi->id, 'status' => 'diajukan']
        );

        return back()->with('success', 'Keluhan berhasil disampaikan.');
    }

    public function show(Keluhan $keluhan): View
    {
        // Ensure pelanggan owns this complaint
        $pelanggan = auth()->user()->pelanggan;
        abort_unless(
            (int) $keluhan->transaksiLaundry->pelanggan_id === (int) $pelanggan?->id,
            403
        );

        $keluhan->load(['transaksiLaundry', 'penangani']);

        return view('pelanggan-portal.keluhan.show', compact('keluhan'));
    }
}
