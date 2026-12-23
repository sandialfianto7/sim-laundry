<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DetailTransaksi extends Model
{
    use HasFactory;

    protected $table = 'detail_transaksi';

    protected $fillable = [
        'transaksi_id',
        'paket_id',
        'nama_paket',
        'jenis_satuan',
        'jumlah_asli',
        'harga_satuan',
        'jumlah_berat',
        'subtotal',
        'catatan_pakaian',
    ];

    protected $casts = [
        'jumlah_asli'  => 'decimal:2',
        'harga_satuan' => 'decimal:2',
        'jumlah_berat' => 'decimal:2',
        'subtotal'     => 'decimal:2',
    ];

    public function transaksiLaundry()
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_id');
    }

    public function paketLayanan()
    {
        return $this->belongsTo(PaketLayanan::class, 'paket_id');
    }
}
