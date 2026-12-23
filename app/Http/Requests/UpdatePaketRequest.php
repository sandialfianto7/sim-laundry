<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $paketId = $this->route('paketLayanan')?->id ?? $this->route('paketLayanan');

        return [
            'nama_paket'     => ['required', 'string', 'max:100', Rule::unique('paket_layanan', 'nama_paket')->ignore($paketId)],
            'jenis_satuan'   => ['required', 'string', 'in:kg,pcs'],
            'tarif'          => ['required', 'numeric', 'min:0'],
            'estimasi_waktu' => ['required', 'integer', 'min:1', 'max:65535'],
            'is_aktif'       => ['boolean'],
        ];
    }
}
