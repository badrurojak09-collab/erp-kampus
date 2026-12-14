<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KurikulumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() ?? false;
    }

    public function rules(): array
    {
        $kurikulum = $this->route('kurikulum');

        return [
            'prodi_id' => [
                'required',
                'integer',
                'exists:prodi,id',
                Rule::unique('kurikulum', 'prodi_id')
                    ->where(fn ($query) => $query->where('nama', $this->input('nama')))
                    ->ignore($kurikulum),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'tahun_mulai' => ['required', 'integer', 'digits:4', 'between:2000,'.(date('Y') + 1)],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'prodi_id' => 'program studi',
            'nama' => 'nama kurikulum',
            'tahun_mulai' => 'tahun mulai',
            'is_aktif' => 'status aktif',
        ];
    }
}
