<?php

namespace App\Http\Requests;

use App\Models\MbkmProgram;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MbkmProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:200'],
            'jenis' => ['required', Rule::in(array_keys(MbkmProgram::JENIS))],
            'mitra' => ['nullable', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'semester' => ['nullable', 'string', 'max:20'],
            'sks_akui' => ['required', 'integer', 'min:0', 'max:30'],
            'kuota' => ['required', 'integer', 'min:0', 'max:1000'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(array_keys(MbkmProgram::STATUS))],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama program',
            'jenis' => 'jenis program',
            'mitra' => 'mitra',
            'deskripsi' => 'deskripsi',
            'tahun_akademik_id' => 'tahun akademik',
            'semester' => 'semester',
            'sks_akui' => 'SKS diakui',
            'kuota' => 'kuota',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'status' => 'status',
        ];
    }
}
