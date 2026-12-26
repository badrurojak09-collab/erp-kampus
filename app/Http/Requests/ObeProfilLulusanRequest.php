<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ObeProfilLulusanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() || $this->user()?->isOperatorProdi() ?? false;
    }

    public function rules(): array
    {
        return [
            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'kode' => ['required', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
