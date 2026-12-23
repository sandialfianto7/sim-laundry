<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'aksi',
        'model_type',
        'model_id',
        'keterangan',
        'nilai_sebelum',
        'nilai_sesudah',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'nilai_sebelum' => 'array',
        'nilai_sesudah' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
