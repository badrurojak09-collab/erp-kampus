<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WisudaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tahun_wisuda' => ['required', 'integer', 'min:2000', 'max:2100'],
            'tanggal_wisuda' => ['nullable', 'date'],
            'lokasi' => ['nullable', 'string', 'max:200'],
            'kuota' => ['required', 'integer', 'min:0', 'max:10000'],
            'biaya' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tahun_wisuda' => 'tahun wisuda',
            'tanggal_wisuda' => 'tanggal wisuda',
            'lokasi' => 'lokasi',
            'kuota' => 'kuota',
            'biaya' => 'biaya',
            'keterangan' => 'keterangan',
        ];
    }
}
