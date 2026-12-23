<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePembayaranRequest;
use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Services\AuditService;
use App\Services\UploadedFileExtension;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PembayaranController extends Controller
{
    public function store(StorePembayaranRequest $request, TransaksiLaundry $transaksi): JsonResponse|RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $transaksi) {
            $locked = TransaksiLaundry::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
            $sisaTagihan = $locked->sisaTagihan();

            if ($sisaTagihan <= 0) {
                return ['error' => 'Transaksi ini sudah lunas.'];
            }

            if ((float) $request->jumlah > $sisaTagihan) {
                return ['over' => 'Jumlah pembayaran melebihi sisa tagihan.'];
            }

            $buktiPath = null;
            if ($request->hasFile('bukti_transfer')) {
                $file = $request->file('bukti_transfer');
                $extension = UploadedFileExtension::for($file, 'bukti_transfer');
                $filename = Str::random(40) . '.' . $extension;
                $buktiPath = $file->storeAs('bukti_transfer', $filename, 'local');
            }

            $isKasirOrAdmin = auth()->user()->isAdmin() || auth()->user()->isKasir();
            $metode = $request->metode;

            $statusVerifikasi = ($metode === 'tunai' && $isKasirOrAdmin)
                ? 'terverifikasi'
                : 'menunggu';

            $pembayaran = Pembayaran::create([
                'transaksi_id' => $locked->id,
                'jumlah' => $request->jumlah,
                'metode' => $metode,
                'status_verifikasi' => $statusVerifikasi,
                'bukti_transfer' => $buktiPath,
                'tanggal_bayar' => now(),
                'tanggal_verifikasi' => $statusVerifikasi === 'terverifikasi' ? now() : null,
                'diverifikasi_oleh' => $statusVerifikasi === 'terverifikasi' ? auth()->id() : null,
            ]);

            $locked->updateStatusBayar();

            AuditService::log(
                'pembayaran_dicatat',
                $pembayaran,
                "Mencatat pembayaran {$metode} Rp " . number_format((float) $pembayaran->jumlah, 0, ',', '.') . " untuk {$locked->no_resi}",
                null,
                [
                    'transaksi_id' => $locked->id,
                    'metode' => $metode,
                    'jumlah' => (float) $pembayaran->jumlah,
                    'status_verifikasi' => $statusVerifikasi,
                    'status_bayar_transaksi' => $locked->fresh()->status_bayar,
                ]
            );

            return ['ok' => true];
        });

        if (isset($result['error'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $result['error']], 422);
            }

            return back()->with('error', $result['error']);
        }

        if (isset($result['over'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $result['over']], 422);
            }

            return back()->withErrors(['jumlah' => $result['over']])->withInput();
        }

        return back()->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function showBukti(Pembayaran $pembayaran): BinaryFileResponse
    {
        $user = auth()->user();
        $isOwner = $user->isPelanggan()
            && (int) $pembayaran->transaksiLaundry?->pelanggan?->user_id === (int) $user->id;

        if (! ($user->isAdmin() || $user->isKasir() || $isOwner)) {
            abort(403, 'Akses ditolak.');
        }

        if (! $pembayaran->bukti_transfer || ! Storage::disk('local')->exists($pembayaran->bukti_transfer)) {
            abort(404, 'Bukti transfer tidak ditemukan.');
        }

        return response()->download(
            Storage::disk('local')->path($pembayaran->bukti_transfer),
            basename($pembayaran->bukti_transfer),
            [
                'Content-Type' => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
