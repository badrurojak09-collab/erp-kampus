<?php

namespace App\Http\Requests;

use App\Models\MataKuliah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MataKuliahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function rules(): array
    {
        $mataKuliah = $this->route('mata_kuliah');

        return [
            'kode' => [
                'required',
                'string',
                'max:15',
                Rule::unique('mata_kuliah', 'kode')->ignore($mataKuliah),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'sks' => ['required', 'integer', 'between:1,6'],
            'semester' => ['required', 'integer', 'between:1,8'],
            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'jenis' => ['required', Rule::in(array_keys(MataKuliah::JENIS))],
        ];
    }

    public function attributes(): array
    {
        return [
            'kode' => 'kode mata kuliah',
            'nama' => 'nama mata kuliah',
            'sks' => 'SKS',
            'semester' => 'semester',
            'prodi_id' => 'program studi',
            'jenis' => 'jenis mata kuliah',
        ];
    }
}
