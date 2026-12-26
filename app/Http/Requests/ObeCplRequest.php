<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ObeCplRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() || $this->user()?->isOperatorProdi() ?? false;
    }

    public function rules(): array
    {
        return [
            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'kurikulum_id' => ['nullable', 'integer', 'exists:kurikulum,id'],
            'kode' => ['required', 'string', 'max:30'],
            'kategori' => ['required', Rule::in(['sikap', 'pengetahuan', 'keterampilan_umum', 'keterampilan_khusus'])],
            'deskripsi' => ['required', 'string'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
