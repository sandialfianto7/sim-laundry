<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKeluhanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'        => ['required', 'in:diproses,selesai'],
            'tindak_lanjut' => ['nullable', 'required_if:status,selesai', 'string', 'max:1000'],
        ];
    }
}
