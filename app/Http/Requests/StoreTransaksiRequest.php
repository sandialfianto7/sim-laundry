<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pelanggan_id'             => ['required', 'integer', 'exists:pelanggan,id'],
            'catatan'                  => ['nullable', 'string', 'max:1000'],
            'diskon'                   => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'biaya_tambahan'           => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'details'                  => ['required', 'array', 'min:1'],
            'details.*.paket_id'       => [
                'required',
                'integer',
                'distinct',
                Rule::exists('paket_layanan', 'id')->where('is_aktif', true),
            ],
            'details.*.jumlah_berat'   => ['required', 'numeric', 'gt:0', 'max:100000'],
            'details.*.catatan_pakaian' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'details.required'          => 'Minimal satu detail transaksi harus diisi.',
            'details.*.paket_id.exists' => 'Paket layanan tidak valid atau tidak aktif.',
            'details.*.paket_id.distinct' => 'Paket layanan tidak boleh duplikat.',
            'details.*.jumlah_berat.gt' => 'Jumlah/berat harus lebih dari 0.',
        ];
    }
}
