<?php

namespace App\Services;

use App\Models\RiwayatStatusTransaksi;
use App\Models\TransaksiLaundry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StatusTransaksiService
{
    public const STATUS = [
        'antre' => 'Antre',
        'cuci' => 'Cuci',
        'setrika' => 'Setrika',
        'siap_diambil' => 'Siap Diambil',
        'diantar' => 'Diantar',
        'selesai' => 'Selesai',
    ];

    public const URUTAN = ['antre', 'cuci', 'setrika', 'siap_diambil', 'diantar', 'selesai'];

    public function nextStatus(TransaksiLaundry $transaksi): ?string
    {
        $currentIndex = array_search($transaksi->status_proses, self::URUTAN, true);
        if ($currentIndex === false || ! isset(self::URUTAN[$currentIndex + 1])) {
            return null;
        }

        $nextStatus = self::URUTAN[$currentIndex + 1];

        // Pesanan antar-sendiri tidak melalui tahap kurir.
        if ($nextStatus === 'diantar' && $transaksi->metode_pengiriman !== 'kurir') {
            return 'selesai';
        }

        return $nextStatus;
    }

    /**
     * Satu jalur perubahan status: validasi transisi, tulis riwayat, audit, dan update.
     */
    public function lanjutkan(TransaksiLaundry $transaksi, ?string $keterangan = null): string
    {
        return DB::transaction(function () use ($transaksi, $keterangan) {
            $locked = TransaksiLaundry::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();

            $nextStatus = $this->nextStatus($locked);

            if ($nextStatus === null) {
                throw ValidationException::withMessages([
                    'status_proses' => 'Status tidak dapat diubah.',
                ]);
            }

            if (in_array($nextStatus, ['diantar', 'selesai'], true) && $locked->sisaTagihan() > 0) {
                throw ValidationException::withMessages([
                    'status_proses' => 'Transaksi belum lunas. Selesaikan pembayaran sebelum penyerahan cucian.',
                ]);
            }

            $before = $locked->status_proses;
            $updateData = ['status_proses' => $nextStatus];

            if ($nextStatus === 'siap_diambil' && $locked->ready_at === null) {
                $updateData['ready_at'] = now();
            }

            $locked->update($updateData);

            $this->catatRiwayat($locked, $before, $nextStatus, $keterangan);

            AuditService::log(
                'status_cucian_diubah',
                $locked,
                "Status {$locked->no_resi} diubah dari {$before} ke {$nextStatus}",
                ['status_proses' => $before],
                ['status_proses' => $nextStatus]
            );

            return $nextStatus;
        });
    }

    public function catatAwal(TransaksiLaundry $transaksi): void
    {
        $this->catatRiwayat($transaksi, null, $transaksi->status_proses, 'Pesanan dibuat.');
    }

    public function tandaiDiambil(TransaksiLaundry $transaksi, ?string $keterangan = null): string
    {
        $status = $transaksi->pakaiKurir() ? 'diantar' : 'selesai';

        DB::transaction(function () use ($transaksi, $keterangan, $status) {
            $locked = TransaksiLaundry::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
            $before = $locked->status_proses;

            $locked->update(['status_proses' => $status]);

            $this->catatRiwayat($locked, $before, $status, $keterangan);

            AuditService::log(
                'status_cucian_diubah',
                $locked,
                "Status {$locked->no_resi} diubah dari {$before} ke {$status}",
                ['status_proses' => $before],
                ['status_proses' => $status]
            );
        });

        return $status;
    }

    private function catatRiwayat(
        TransaksiLaundry $transaksi,
        ?string $dari,
        string $ke,
        ?string $keterangan = null
    ): void {
        RiwayatStatusTransaksi::create([
            'transaksi_id' => $transaksi->id,
            'status_dari' => $dari,
            'status_ke' => $ke,
            'waktu' => now(),
            'user_id' => auth()->id(),
            'keterangan' => $keterangan,
        ]);
    }
}
