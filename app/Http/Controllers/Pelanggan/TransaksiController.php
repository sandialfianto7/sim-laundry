<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\TransaksiLaundry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function index(Request $request): View
    {
        $pelanggan = auth()->user()->pelanggan;

        $query = TransaksiLaundry::where('pelanggan_id', $pelanggan?->id)
            ->with(['detailTransaksi'])
            ->latest('tanggal_terima');

        if ($q = $this->stringFilter($request, 'q')) {
            $query->where('no_resi', 'like', "%{$q}%");
        }

        if ($status = $this->stringFilter($request, 'status')) {
            $query->where('status_proses', $status);
        }

        if ($statusBayar = $this->stringFilter($request, 'status_bayar')) {
            $query->where('status_bayar', $statusBayar);
        }

        if ($tanggalAwal = $this->dateFilter($request, 'tanggal_awal')) {
            $query->whereDate('tanggal_terima', '>=', $tanggalAwal);
        }

        if ($tanggalAkhir = $this->dateFilter($request, 'tanggal_akhir')) {
            $query->whereDate('tanggal_terima', '<=', $tanggalAkhir);
        }

        $transaksis = $query->paginate(15)->withQueryString();

        return view('pelanggan-portal.transaksi.index', compact('transaksis', 'status'));
    }

    public function show(TransaksiLaundry $transaksi): View
    {
        $this->authorize('view', $transaksi);

        $transaksi->load(['detailTransaksi', 'pembayaran', 'keluhan', 'serahTerima.petugas', 'riwayatStatus.user']);

        $sisaTersedia = $transaksi->sisaTersedia();

        return view('pelanggan-portal.transaksi.show', compact('transaksi', 'sisaTersedia'));
    }

    public function nota(TransaksiLaundry $transaksi): View
    {
        $this->authorize('view', $transaksi);

        $transaksi->load(['pelanggan', 'user', 'detailTransaksi', 'pembayaran']);

        return view('pelanggan-portal.transaksi.nota', compact('transaksi'));
    }
}
