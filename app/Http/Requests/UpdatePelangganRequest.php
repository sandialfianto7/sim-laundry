<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'       => ['required', 'string', 'max:100'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'alamat'     => ['required', 'string', 'max:500'],
        ];
    }
}
