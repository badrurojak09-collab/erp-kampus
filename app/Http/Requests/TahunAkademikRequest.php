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
            'is_aktif' => 'status aktif',
        ];
    }
}
