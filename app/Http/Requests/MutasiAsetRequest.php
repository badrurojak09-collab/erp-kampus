<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MutasiAsetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminUmum();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lokasi_tujuan' => ['required', 'string', 'max:100'],
            'penanggung_jawab_tujuan' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
