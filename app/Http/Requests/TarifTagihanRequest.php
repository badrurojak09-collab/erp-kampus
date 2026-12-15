<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TarifTagihanRequest extends FormRequest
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
            'jenis_tagihan_id' => ['required', 'exists:jenis_tagihan,id'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'angkatan' => ['nullable', 'integer', 'between:2000,2100'],
            'mahasiswa_id' => ['nullable', 'exists:mahasiswa,id'],
            'nominal' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jenis_tagihan_id' => 'jenis tagihan',
            'prodi_id' => 'program studi',
            'angkatan' => 'angkatan',
            'mahasiswa_id' => 'mahasiswa',
            'nominal' => 'nominal',
        ];
    }
}
