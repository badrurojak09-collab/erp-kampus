<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ObeCpmkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() || $this->user()?->isOperatorProdi() || $this->user()?->isDosen() ?? false;
    }

    public function rules(): array
    {
        return [
            'mata_kuliah_id' => ['required', 'integer', 'exists:mata_kuliah,id'],
            'kode' => ['required', 'string', 'max:30'],
            'deskripsi' => ['required', 'string'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
