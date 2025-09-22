<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'nome' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'permissao' => ['in:user,admin'],
        ];

        if ($this->has('google_id')) {
            $rules['google_id'] = ['required', 'string', 'max:255', 'unique:users,google_id'];
            $rules['senha'] = ['nullable', 'string', 'min:8'];
        } else {
            $rules['senha'] = ['required', 'string', 'min:8'];
            $rules['google_id'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    public function authorize(): bool
    {
        return true;
    }
}
