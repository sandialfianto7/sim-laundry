<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Keluhan extends Model
{
    use HasFactory;

    protected $table = 'keluhan';

    protected $fillable = [
        'transaksi_id',
        'isi_keluhan',
        'status',
        'tindak_lanjut',
        'ditangani_oleh',
        'tanggal_keluhan',
    ];

    protected $casts = [
        'tanggal_keluhan' => 'datetime',
    ];

    public function transaksiLaundry()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_id');
    }

    public function penangani()
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }
}
