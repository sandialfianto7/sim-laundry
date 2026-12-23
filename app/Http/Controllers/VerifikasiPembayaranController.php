<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifikasiPembayaranController extends Controller
{
    public function approve(Pembayaran $pembayaran): RedirectResponse
    {
        $result = DB::transaction(function () use ($pembayaran) {
            $lockedPayment = Pembayaran::where('id', $pembayaran->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status_verifikasi !== 'menunggu') {
                return ['error' => 'Pembayaran sudah diproses.'];
            }

            $lockedTrx = TransaksiLaundry::where('id', $lockedPayment->transaksi_id)->lockForUpdate()->firstOrFail();
            if ((float) $lockedPayment->jumlah > $lockedTrx->sisaTagihan()) {
                return ['error' => 'Nominal melebihi sisa tagihan transaksi saat ini.'];
            }

            $before = ['status_verifikasi' => $lockedPayment->status_verifikasi];

            $lockedPayment->update([
                'status_verifikasi' => 'terverifikasi',
                'tanggal_verifikasi' => now(),
                'diverifikasi_oleh' => auth()->id(),
            ]);

            $lockedTrx->updateStatusBayar();

            AuditService::log(
                'pembayaran_diverifikasi',
                $lockedPayment,
                "Menyetujui pembayaran #{$lockedPayment->id} ({$lockedTrx->no_resi})",
                $before,
                ['status_verifikasi' => 'terverifikasi', 'status_bayar_transaksi' => $lockedTrx->fresh()->status_bayar]
            );

            return ['ok' => true];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function reject(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $request->validate([
            'catatan_kasir' => ['required', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($request, $pembayaran) {
            $lockedPayment = Pembayaran::where('id', $pembayaran->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status_verifikasi !== 'menunggu') {
                return ['error' => 'Pembayaran sudah diproses.'];
            }

            $before = ['status_verifikasi' => $lockedPayment->status_verifikasi];

            $lockedPayment->update([
                'status_verifikasi' => 'ditolak',
                'tanggal_verifikasi' => now(),
                'diverifikasi_oleh' => auth()->id(),
                'catatan_kasir' => $request->catatan_kasir,
            ]);

            $lockedTrx = TransaksiLaundry::where('id', $lockedPayment->transaksi_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedTrx->updateStatusBayar();

            AuditService::log(
                'pembayaran_ditolak',
                $lockedPayment,
                "Menolak pembayaran #{$lockedPayment->id} ({$lockedTrx->no_resi})",
                $before,
                ['status_verifikasi' => 'ditolak', 'catatan_kasir' => $request->catatan_kasir]
            );

            return ['ok' => true];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', 'Pembayaran berhasil ditolak.');
    }
}
