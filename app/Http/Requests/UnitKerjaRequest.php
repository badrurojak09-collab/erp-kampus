<?php

namespace App\Http\Requests;

use App\Models\UnitKerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminSdm();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unit = $this->route('unit_kerja');

        return [
            'kode' => ['required', 'string', 'max:20', Rule::unique('unit_kerja', 'kode')->ignore($unit?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', Rule::in(array_keys(UnitKerja::JENIS))],
            'fakultas_id' => ['nullable', 'exists:fakultas,id'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
        ];
    }
}
