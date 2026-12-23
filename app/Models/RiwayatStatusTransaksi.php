<?php

namespace App\Models;

use App\Services\StatusTransaksiService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RiwayatStatusTransaksi extends Model
{
    use HasFactory;

    protected $table = 'riwayat_status_transaksi';

    protected $fillable = [
        'transaksi_id',
        'status_dari',
        'status_ke',
        'waktu',
        'user_id',
        'keterangan',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    public function transaksiLaundry()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getLabelStatusDariAttribute(): string
    {
        return $this->status_dari
            ? (StatusTransaksiService::STATUS[$this->status_dari] ?? ucfirst(str_replace('_', ' ', $this->status_dari)))
            : 'Pesanan Dibuat';
    }

    public function getLabelStatusKeAttribute(): string
    {
        return StatusTransaksiService::STATUS[$this->status_ke]
            ?? ucfirst(str_replace('_', ' ', (string) $this->status_ke));
    }
}
