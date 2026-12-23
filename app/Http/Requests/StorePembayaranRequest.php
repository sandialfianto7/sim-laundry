<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'metode'          => ['required', 'in:tunai,transfer'],
            'jumlah'          => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'bukti_transfer'  => [
                'nullable',
                'required_if:metode,transfer',
                'file',
                'mimes:jpeg,jpg,png,pdf',
                'max:2048',
            ],
        ];
    }
}
