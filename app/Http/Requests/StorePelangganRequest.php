<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'         => ['required', 'string', 'max:100'],
            'no_telepon'   => ['required', 'string', 'max:20'],
            'alamat'       => ['required', 'string', 'max:500'],
            // Optional linked user creation
            'create_user'  => ['boolean'],
            'email'        => ['nullable', 'required_if:create_user,true', 'email', 'max:150', 'unique:users,email'],
            'password'              => ['nullable', 'required_if:create_user,true', 'string', 'min:8'],
            'password_confirmation' => ['nullable', 'required_if:create_user,true', 'same:password'],
        ];
    }
}
