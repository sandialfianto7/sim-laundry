<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SerahTerimaCucian extends Model
{
    protected $table = 'serah_terima_cucian';

    protected $fillable = [
        'transaksi_id',
        'jenis',
        'petugas_id',
        'waktu_catat',
        'status_saat_catat',
        'nama_penerima',
        'catatan',
        'bukti_foto',
    ];

    protected $casts = [
        'waktu_catat' => 'datetime',
    ];

    public function transaksiLaundry()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
