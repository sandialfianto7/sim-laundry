<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;

class PaketLayanan extends Model
{
    use HasFactory;

    protected $table = 'paket_layanan';

    protected $fillable = [
        'nama_paket',
        'jenis_satuan',
        'tarif',
        'estimasi_waktu',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
        'tarif' => 'decimal:2',
    ];

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksi::class, 'paket_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }
}
