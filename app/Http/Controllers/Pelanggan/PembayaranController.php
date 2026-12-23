<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePembayaranRequest;
use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Services\AuditService;
use App\Services\UploadedFileExtension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PembayaranController extends Controller
{
    public function store(StorePembayaranRequest $request, TransaksiLaundry $transaksi): RedirectResponse
    {
        $this->authorize('create', [Pembayaran::class, $transaksi]);

        if ($request->metode !== 'transfer') {
            return back()->with('error', 'Pelanggan hanya dapat membayar via transfer.');
        }

        $result = DB::transaction(function () use ($request, $transaksi) {
            $locked = TransaksiLaundry::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
            $sisaTersedia = $locked->sisaTersedia();

            if ($sisaTersedia <= 0) {
                return ['error' => 'Transaksi ini sudah lunas atau menunggu verifikasi pembayaran.'];
            }

            if ((float) $request->jumlah > $sisaTersedia) {
                return ['over' => 'Nominal transfer melebihi sisa tagihan yang tersedia.'];
            }

            $file = $request->file('bukti_transfer');
            $filename = Str::random(40) . '.' . UploadedFileExtension::for($file, 'bukti_transfer');
            $path = $file->storeAs('bukti_transfer', $filename, 'local');

            $pembayaran = Pembayaran::create([
                'transaksi_id' => $locked->id,
                'jumlah' => $request->jumlah,
                'metode' => 'transfer',
                'status_verifikasi' => 'menunggu',
                'bukti_transfer' => $path,
                'tanggal_bayar' => now(),
            ]);

            AuditService::log(
                'konfirmasi_transfer_pelanggan',
                $pembayaran,
                "Pelanggan mengirim bukti transfer untuk {$locked->no_resi}",
                null,
                ['jumlah' => (float) $pembayaran->jumlah, 'status_verifikasi' => 'menunggu']
            );

            return ['ok' => true];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        if (isset($result['over'])) {
            return back()->withErrors(['jumlah' => $result['over']])->withInput();
        }

        return back()->with('success', 'Pembayaran berhasil dikirim, menunggu verifikasi.');
    }
}
