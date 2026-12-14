<?php

namespace App\Http\Requests;

use App\Models\MataKuliah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'kurikulum_id' => ['nullable', 'integer', 'exists:kurikulum,id'],
            'prasyarat' => ['nullable', 'array'],
            'prasyarat.*' => ['integer', 'exists:mata_kuliah,id'],
            'jenis' => ['required', Rule::in(array_keys(MataKuliah::JENIS))],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $mataKuliah = $this->route('mata_kuliah');

                if ($mataKuliah === null) {
                    return;
                }

                if (in_array($mataKuliah->id, array_map('intval', $this->input('prasyarat', [])), true)) {
                    $validator->errors()->add('prasyarat', 'Mata kuliah tidak boleh menjadi prasyarat bagi dirinya sendiri.');
                }
            },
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
            'kurikulum_id' => 'kurikulum',
            'prasyarat' => 'mata kuliah prasyarat',
            'prasyarat.*' => 'mata kuliah prasyarat',
            'jenis' => 'jenis mata kuliah',
        ];
    }
}
