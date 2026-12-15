<?php

namespace App\Http\Requests;

use App\Models\Prodi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function rules(): array
    {
        $prodi = $this->route('prodi');

        return [
            'fakultas_id' => ['nullable', 'integer', 'exists:fakultas,id'],
            'kode_prodi' => [
                'required',
                'string',
                'max:10',
                Rule::unique('prodi', 'kode_prodi')->ignore($prodi),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'jenjang' => ['required', Rule::in(Prodi::JENJANG)],
        ];
    }

    public function attributes(): array
    {
        return [
            'fakultas_id' => 'fakultas',
            'kode_prodi' => 'kode program studi',
            'nama' => 'nama program studi',
            'jenjang' => 'jenjang',
        ];
    }
}
