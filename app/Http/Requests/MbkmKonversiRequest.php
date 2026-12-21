<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MbkmKonversiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() ?? false;
    }

    public function rules(): array
    {
        return [
            'mata_kuliah_id' => ['required', 'integer', 'exists:mata_kuliah,id'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'sks' => ['nullable', 'integer', 'min:1', 'max:30'],
            'nilai_angka' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'mata_kuliah_id' => 'mata kuliah',
            'kelas_id' => 'kelas',
            'sks' => 'SKS',
            'nilai_angka' => 'nilai angka',
        ];
    }
}
