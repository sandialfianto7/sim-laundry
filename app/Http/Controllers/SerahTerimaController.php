<?php

namespace App\Http\Controllers;

use App\Models\SerahTerimaCucian;
use App\Models\TransaksiLaundry;
use App\Services\AuditService;
use App\Services\StatusTransaksiService;
use App\Services\UploadedFileExtension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SerahTerimaController extends Controller
{
    public function store(Request $request, TransaksiLaundry $transaksi): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:penyerahan,pengambilan'],
            'nama_penerima' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'bukti_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $record = DB::transaction(function () use ($request, $validated, $transaksi) {
            $locked = TransaksiLaundry::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
            $jenis = $validated['jenis'];

            if ($jenis === 'penyerahan' && $locked->status_proses !== 'antre') {
                throw ValidationException::withMessages([
                    'jenis' => 'Penyerahan cucian masuk hanya dapat dicatat saat status antre.',
                ]);
            }

            if ($jenis === 'pengambilan') {
                if ($locked->status_proses !== 'siap_diambil') {
                    throw ValidationException::withMessages([
                        'jenis' => 'Pengambilan hanya dapat dicatat saat status siap diambil.',
                    ]);
                }

                if ($locked->sisaTagihan() > 0) {
                    throw ValidationException::withMessages([
                        'jenis' => 'Transaksi belum lunas. Selesaikan pembayaran sebelum pengambilan.',
                    ]);
                }
            }

            $buktiPath = null;
            if ($request->hasFile('bukti_foto')) {
                $file = $request->file('bukti_foto');
                $extension = UploadedFileExtension::for($file, 'bukti_foto');
                $filename = Str::random(40) . '.' . $extension;
                $buktiPath = $file->storeAs('bukti_serah_terima', $filename, 'local');
            }

            $record = SerahTerimaCucian::create([
                'transaksi_id' => $locked->id,
                'jenis' => $jenis,
                'petugas_id' => auth()->id(),
                'waktu_catat' => now(),
                'status_saat_catat' => $locked->status_proses,
                'nama_penerima' => $validated['nama_penerima'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'bukti_foto' => $buktiPath,
            ]);

            if ($jenis === 'pengambilan') {
                app(StatusTransaksiService::class)->tandaiDiambil(
                    $locked,
                    'Serah terima dicatat: ' . ($validated['nama_penerima'] ?? 'penerima')
                );
            }

            return $record;
        });

        AuditService::log(
            'serah_terima_dicatat',
            $transaksi,
            "Mencatat {$validated['jenis']} cucian ({$transaksi->no_resi})",
            null,
            [
                'jenis' => $record->jenis,
                'status_saat_catat' => $record->status_saat_catat,
                'nama_penerima' => $record->nama_penerima,
            ]
        );

        return back()->with('success', 'Catatan serah terima cucian berhasil disimpan.');
    }

    public function showBukti(SerahTerimaCucian $serahTerima): BinaryFileResponse
    {
        $user = auth()->user();
        $isOwner = $user->isPelanggan()
            && (int) $serahTerima->transaksiLaundry?->pelanggan?->user_id === (int) $user->id;

        if (! ($user->isAdmin() || $user->isKasir() || $isOwner)) {
            abort(403, 'Akses ditolak.');
        }

        if (! $serahTerima->bukti_foto || ! Storage::disk('local')->exists($serahTerima->bukti_foto)) {
            abort(404, 'Bukti serah terima tidak ditemukan.');
        }

        return response()->download(
            Storage::disk('local')->path($serahTerima->bukti_foto),
            basename($serahTerima->bukti_foto),
            [
                'Content-Type' => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
