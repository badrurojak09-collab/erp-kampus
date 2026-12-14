<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FakultasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['super_admin', 'admin_akademik']) ?? false;
    }

    public function rules(): array
    {
        $fakultas = $this->route('fakultas');

        return [
            'kode' => [
                'required',
                'string',
                'max:10',
                Rule::unique('fakultas', 'kode')->ignore($fakultas),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'dekan' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kode' => 'kode fakultas',
            'nama' => 'nama fakultas',
            'dekan' => 'nama dekan',
        ];
    }
}
