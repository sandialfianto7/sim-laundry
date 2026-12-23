<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TransaksiLaundry extends Model
{
    use HasFactory;

    protected $table = 'transaksi_laundry';

    protected $fillable = [
        'pelanggan_id',
        'user_id',
        'tanggal_terima',
        'estimasi_selesai',
        'ready_at',
        'status_proses',
        'subtotal_awal',
        'diskon',
        'biaya_tambahan',
        'total_biaya',
        'status_bayar',
        'catatan',
        'sumber_pesanan',
        'metode_pengiriman',
        'berat_per_item',
        'jumlah_item',
        'berat_total',
        'tambahan_setrika',
        'jarak_km',
        'tarif_cuci_per_kg',
        'tarif_setrika_per_kg',
        'tarif_ongkir_per_km',
        'biaya_cuci',
        'biaya_setrika',
        'biaya_ongkir',
    ];

    protected $casts = [
        'tanggal_terima'   => 'datetime',
        'estimasi_selesai' => 'datetime',
        'ready_at'         => 'datetime',
        'subtotal_awal'    => 'decimal:2',
        'diskon'           => 'decimal:2',
        'biaya_tambahan'   => 'decimal:2',
        'total_biaya'      => 'decimal:2',
        'berat_per_item'   => 'decimal:2',
        'berat_total'      => 'decimal:2',
        'tambahan_setrika' => 'boolean',
        'jarak_km'         => 'decimal:2',
        'tarif_cuci_per_kg' => 'decimal:2',
        'tarif_setrika_per_kg' => 'decimal:2',
        'tarif_ongkir_per_km' => 'decimal:2',
        'biaya_cuci'       => 'decimal:2',
        'biaya_setrika'    => 'decimal:2',
        'biaya_ongkir'     => 'decimal:2',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'transaksi_id');
    }

    public function keluhan()
    {
        return $this->hasMany(Keluhan::class, 'transaksi_id');
    }

    public function serahTerima()
    {
        return $this->hasMany(SerahTerimaCucian::class, 'transaksi_id')->latest('waktu_catat');
    }

    public function chatPesanans()
    {
        return $this->hasMany(ChatPesanan::class, 'transaksi_id');
    }

    public function riwayatStatus()
    {
        return $this->hasMany(RiwayatStatusTransaksi::class, 'transaksi_id')->latest('waktu');
    }

    public function isPesananCustom(): bool
    {
        return $this->sumber_pesanan === 'pelanggan';
    }

    public function pakaiKurir(): bool
    {
        return $this->metode_pengiriman === 'kurir';
    }

    /**
     * Chat with the counter is available while the laundry is being processed.
     */
    public function bisaChat(): bool
    {
        return in_array($this->status_proses, ['cuci', 'setrika', 'siap_diambil', 'diantar'], true);
    }

    /**
     * Total amount that has been paid and verified.
     */
    public function totalTerbayar(): float
    {
        return (float) $this->pembayaran()
            ->where('status_verifikasi', 'terverifikasi')
            ->sum('jumlah');
    }

    /**
     * Total amount waiting for verification (pending transfer confirmations).
     */
    public function totalMenungguVerifikasi(): float
    {
        return (float) $this->pembayaran()
            ->where('status_verifikasi', 'menunggu')
            ->sum('jumlah');
    }

    /**
     * Remaining balance.
     */
    public function sisaTagihan(): float
    {
        return max(0, (float) $this->total_biaya - $this->totalTerbayar());
    }

    /**
     * Balance still available for a new payment, excluding pending confirmations
     * so several pending transfers cannot be stacked beyond the invoice.
     */
    public function sisaTersedia(): float
    {
        return max(0, $this->sisaTagihan() - $this->totalMenungguVerifikasi());
    }

    /**
     * Recompute and save status_bayar based on verified payments.
     */
    public function updateStatusBayar(): void
    {
        $status = $this->totalTerbayar() >= (float) $this->total_biaya
            ? 'lunas'
            : 'belum_lunas';

        $this->update(['status_bayar' => $status]);
    }
}
