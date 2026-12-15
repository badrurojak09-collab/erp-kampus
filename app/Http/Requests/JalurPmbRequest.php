<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JalurPmbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminPmb() ?? false;
    }

    public function rules(): array
    {
        $jalur = $this->route('jalur');

        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                'alpha_dash',
                Rule::unique('jalur_pmb', 'kode')->ignore($jalur),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'biaya_pendaftaran' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'is_aktif' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.alpha_dash' => 'Kode jalur hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
        ];
    }

    public function attributes(): array
    {
        return [
            'kode' => 'kode jalur',
            'nama' => 'nama jalur',
            'biaya_pendaftaran' => 'biaya pendaftaran',
            'keterangan' => 'keterangan',
            'is_aktif' => 'status aktif',
        ];
    }
}
