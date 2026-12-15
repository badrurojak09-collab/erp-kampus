<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BeasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminKeuangan();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'jenis_potongan' => ['required', Rule::in(['persen', 'nominal'])],
            'nilai' => [
                'required',
                'numeric',
                'min:0',
                Rule::when($this->input('jenis_potongan') === 'persen', ['max:100']),
            ],
            'tahun_akademik_id' => ['required', 'exists:tahun_akademik,id'],
            'is_aktif' => ['boolean'],
            'mahasiswa' => ['array'],
            'mahasiswa.*' => ['integer', 'exists:mahasiswa,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama beasiswa',
            'jenis_potongan' => 'jenis potongan',
            'nilai' => 'nilai potongan',
            'tahun_akademik_id' => 'tahun akademik',
            'mahasiswa' => 'penerima',
        ];
    }
}
