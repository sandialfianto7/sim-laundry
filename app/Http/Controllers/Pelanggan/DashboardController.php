<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\TransaksiLaundry;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $pelanggan = auth()->user()->pelanggan;

        $aktifOrders = TransaksiLaundry::where('pelanggan_id', $pelanggan?->id)
            ->where('status_proses', '!=', 'selesai')
            ->with(['detailTransaksi'])
            ->withSum(['pembayaran as total_terbayar' => fn ($query) => $query
                ->where('status_verifikasi', 'terverifikasi')], 'jumlah')
            ->latest()
            ->get();

        return view('pelanggan-portal.dashboard', compact('pelanggan', 'aktifOrders'));
    }
}
