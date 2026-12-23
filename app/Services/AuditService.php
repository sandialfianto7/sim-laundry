<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class AuditService
{
    /**
     * Keys that must never be persisted to audit logs.
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'token',
        '_token',
    ];

    public static function log(
        string $aksi,
        Model $model,
        ?string $keterangan = null,
        ?array $sebelum = null,
        ?array $sesudah = null
    ): void {
        AuditLog::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'model_type' => class_basename($model),
            'model_id' => $model->getKey(),
            'keterangan' => $keterangan,
            'nilai_sebelum' => self::sanitize($sebelum),
            'nilai_sesudah' => self::sanitize($sesudah),
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }

    private static function sanitize(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        return Arr::except($data, self::SENSITIVE_KEYS);
    }
}
