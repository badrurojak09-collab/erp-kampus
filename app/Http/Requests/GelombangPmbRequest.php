<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GelombangPmbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminPmb() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'tahun' => ['required', 'integer', 'digits:4', 'between:2000,'.(date('Y') + 2)],
            'tanggal_buka' => ['required', 'date'],
            'tanggal_tutup' => ['required', 'date', 'after_or_equal:tanggal_buka'],
            'kuota' => ['required', 'integer', 'min:1', 'max:10000'],
            'daya_tampung' => ['required', 'integer', 'min:1', 'max:10000'],
            'pakai_standar' => ['sometimes', 'boolean'],
            'is_aktif' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama gelombang',
            'tahun' => 'tahun',
            'tanggal_buka' => 'tanggal buka',
            'tanggal_tutup' => 'tanggal tutup',
            'kuota' => 'kuota pendaftar',
            'daya_tampung' => 'daya tampung',
            'pakai_standar' => 'pakai standar',
            'is_aktif' => 'status aktif',
        ];
    }
}
