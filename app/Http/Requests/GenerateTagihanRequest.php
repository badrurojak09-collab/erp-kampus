<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateTagihanRequest extends FormRequest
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
            'tahun_akademik_id' => ['required', 'exists:tahun_akademik,id'],
            'jenis_tagihan_id' => ['required', 'exists:jenis_tagihan,id'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'angkatan' => ['nullable', 'integer', 'between:2000,2100'],
            'jatuh_tempo' => ['required', 'date', 'after_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tahun_akademik_id' => 'tahun akademik',
            'jenis_tagihan_id' => 'jenis tagihan',
            'prodi_id' => 'program studi',
            'angkatan' => 'angkatan',
            'jatuh_tempo' => 'jatuh tempo',
            'keterangan' => 'keterangan',
        ];
    }
}
