<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class UploadedFileExtension
{
    /** @var array<string, string> */
    private const MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    /**
     * Ambil ekstensi dari MIME yang terdeteksi server, bukan dari nama file klien.
     */
    public static function for(UploadedFile $file, string $field = 'file'): string
    {
        $mime = strtolower((string) $file->getMimeType());

        if (! isset(self::MIME_TO_EXTENSION[$mime])) {
            throw ValidationException::withMessages([
                $field => 'Jenis berkas tidak didukung. Gunakan JPG, PNG, atau PDF.',
            ]);
        }

        return self::MIME_TO_EXTENSION[$mime];
    }
}
