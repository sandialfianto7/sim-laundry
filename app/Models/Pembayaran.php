<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'transaksi_id',
        'jumlah',
        'metode',
        'status_verifikasi',
        'bukti_transfer',
        'tanggal_bayar',
        'tanggal_verifikasi',
        'diverifikasi_oleh',
        'catatan_kasir',
    ];

    protected $casts = [
        'jumlah'             => 'decimal:2',
        'tanggal_bayar'      => 'datetime',
        'tanggal_verifikasi' => 'datetime',
    ];

    public function transaksiLaundry()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_id');
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
