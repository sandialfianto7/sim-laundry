<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatPesanan extends Model
{
    use HasFactory;

    protected $table = 'chat_pesanan';

    protected $fillable = [
        'transaksi_id',
        'pengirim_id',
        'peran',
        'pesan',
        'dibaca_pelanggan_at',
        'dibaca_petugas_at',
    ];

    protected $casts = [
        'dibaca_pelanggan_at' => 'datetime',
        'dibaca_petugas_at' => 'datetime',
    ];

    public function transaksiLaundry()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_id');
    }

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }

    public function scopeUntukPelanggan($query)
    {
        return $query->where('peran', '!=', 'pelanggan')->whereNull('dibaca_pelanggan_at');
    }

    public function scopeUntukPetugas($query)
    {
        return $query->where('peran', 'pelanggan')->whereNull('dibaca_petugas_at');
    }
}
