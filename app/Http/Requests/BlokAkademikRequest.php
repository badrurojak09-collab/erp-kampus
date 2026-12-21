<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BlokAkademikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'tanggal_krs_mulai' => ['nullable', 'date'],
            'tanggal_krs_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_krs_mulai'],
            'tanggal_nilai_selesai' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama blok',
            'tahun_akademik_id' => 'tahun akademik',
            'urutan' => 'urutan',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'tanggal_krs_mulai' => 'tanggal KRS mulai',
            'tanggal_krs_selesai' => 'tanggal KRS selesai',
            'tanggal_nilai_selesai' => 'tanggal nilai selesai',
        ];
    }
}
