<?php

namespace App\Http\Requests;

use App\Models\TahunAkademik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TahunAkademikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function rules(): array
    {
        $tahunAkademik = $this->route('tahun_akademik');

        return [
            'tahun' => [
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_akademik', 'tahun')
                    ->where(fn ($query) => $query->where('semester', $this->input('semester')))
                    ->ignore($tahunAkademik),
            ],
            'semester' => ['required', Rule::in(TahunAkademik::SEMESTER)],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'required_with:tanggal_mulai', 'after_or_equal:tanggal_mulai'],
            'jumlah_pertemuan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'krs_mulai_at' => ['nullable', 'date'],
            'krs_selesai_at' => ['nullable', 'date', 'after_or_equal:krs_mulai_at'],
            'nilai_mulai_at' => ['nullable', 'date'],
            'nilai_selesai_at' => ['nullable', 'date', 'after_or_equal:nilai_mulai_at'],
            'nilai_sah_at' => ['nullable', 'date'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun.regex' => 'Format tahun akademik harus seperti 2025/2026.',
            'tahun.unique' => 'Tahun akademik dan semester tersebut sudah ada.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tahun' => 'tahun akademik',
            'semester' => 'semester',
            'tanggal_mulai' => 'tanggal mulai semester',
            'tanggal_selesai' => 'tanggal selesai semester',
            'jumlah_pertemuan' => 'jumlah pertemuan',
            'krs_mulai_at' => 'mulai masa KRS',
            'krs_selesai_at' => 'selesai masa KRS',
            'nilai_mulai_at' => 'mulai masa input nilai',
            'nilai_selesai_at' => 'selesai masa input nilai',
            'nilai_sah_at' => 'tanggal pengesahan nilai',
            'is_aktif' => 'status aktif',
        ];
    }
}
