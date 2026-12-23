<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePesananCustomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPelanggan() === true;
    }

    public function rules(): array
    {
        return [
            'berat_per_item' => [
                'required',
                'numeric',
                'gt:0',
                'max:' . (float) config('laundry.berat_per_item_maks', 25),
            ],
            'jumlah_item' => [
                'required',
                'integer',
                'min:1',
                'max:' . (int) config('laundry.jumlah_item_maks', 50),
            ],
            'tambahan_setrika' => ['sometimes', 'boolean'],
            'metode_pengiriman' => ['required', 'in:kurir,antar_sendiri'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'berat_per_item.gt' => 'Berat per item harus lebih dari 0 kg.',
            'berat_per_item.max' => 'Berat per item melebihi batas layanan.',
            'jumlah_item.min' => 'Jumlah item minimal 1.',
            'jumlah_item.max' => 'Jumlah item melebihi batas layanan.',
            'metode_pengiriman.in' => 'Metode pengiriman tidak valid.',
        ];
    }
}
