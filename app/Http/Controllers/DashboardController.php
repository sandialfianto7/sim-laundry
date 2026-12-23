<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Keluhan;
use App\Models\PaketLayanan;
use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $dalamProses = TransaksiLaundry::where('status_proses', '!=', 'selesai')->count();
        $siapDiambil = TransaksiLaundry::where('status_proses', 'siap_diambil')->count();
        $baruHariIni = TransaksiLaundry::whereDate('tanggal_terima', today())->count();
        $penerimaanHariIni = Pembayaran::where('status_verifikasi', 'terverifikasi')
            ->whereDate('tanggal_verifikasi', today())
            ->sum('jumlah');

        $latestTransaksi = TransaksiLaundry::with(['pelanggan'])
            ->latest('tanggal_terima')
            ->take(10)
            ->get();

        // Pengingat cucian siap diambil (diurutkan dari yang paling lama menunggu)
        $pengingatSiapDiambil = TransaksiLaundry::with(['pelanggan'])
            ->where('status_proses', 'siap_diambil')
            ->orderByRaw('COALESCE(ready_at, updated_at) ASC')
            ->take(8)
            ->get();

        // Data khusus Admin (strategis) & Kasir (operasional cepat)
        $omzetBulanIni = Pembayaran::where('status_verifikasi', 'terverifikasi')
            ->whereBetween('tanggal_bayar', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('jumlah');
        $nilaiPesananBulanIni = TransaksiLaundry::whereBetween('tanggal_terima', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total_biaya');
        $paketAktifCount = PaketLayanan::where('is_aktif', true)->count();
        $keluhanAktifCount = Keluhan::whereIn('status', ['diajukan', 'diproses'])->count();

        $menungguVerifikasiList = Pembayaran::with(['transaksiLaundry.pelanggan'])
            ->where('status_verifikasi', 'menunggu')
            ->latest('tanggal_bayar')
            ->take(8)
            ->get();
        $menungguVerifikasiCount = Pembayaran::where('status_verifikasi', 'menunggu')->count();
        $antreCount = TransaksiLaundry::where('status_proses', 'antre')->count();
        $cuciSetrikaCount = TransaksiLaundry::whereIn('status_proses', ['cuci', 'setrika'])->count();

        $recentAudits = auth()->user()->isAdmin()
            ? AuditLog::with('user')->latest('created_at')->take(6)->get()
            : collect();

        return view('dashboard', compact(
            'dalamProses',
            'siapDiambil',
            'baruHariIni',
            'penerimaanHariIni',
            'latestTransaksi',
            'pengingatSiapDiambil',
            'omzetBulanIni',
            'nilaiPesananBulanIni',
            'paketAktifCount',
            'keluhanAktifCount',
            'menungguVerifikasiList',
            'menungguVerifikasiCount',
            'antreCount',
            'cuciSetrikaCount',
            'recentAudits'
        ));
    }
}
