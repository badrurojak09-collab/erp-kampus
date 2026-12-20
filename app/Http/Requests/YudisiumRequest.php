<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class YudisiumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'periode' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'file_syarat' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tahun_akademik_id' => 'tahun akademik',
            'periode' => 'periode',
            'catatan' => 'catatan',
            'file_syarat' => 'file syarat',
        ];
    }
}
