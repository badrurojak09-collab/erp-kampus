<?php

namespace App\Http\Requests;

use App\Models\Surat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuratRequest extends FormRequest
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
        $surat = $this->route('surat');

        return [
            'jenis' => ['required', Rule::in(array_keys(Surat::JENIS))],
            'kode_surat' => ['nullable', 'required_if:jenis,keluar', Rule::in(array_keys(Surat::KODE_SURAT))],
            'nomor_surat' => [
                'nullable',
                'required_if:jenis,masuk',
                'string',
                'max:100',
                Rule::unique('surat', 'nomor_surat')->ignore($surat?->id),
            ],
            'tanggal' => ['required', 'date'],
            'pengirim' => ['nullable', 'string', 'max:150'],
            'tujuan' => ['nullable', 'string', 'max:150'],
            'perihal' => ['required', 'string', 'max:200'],
            'sifat' => ['required', Rule::in(array_keys(Surat::SIFAT))],
            'lampiran' => ['nullable', 'string', 'max:150'],
            'file_scan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'status' => ['required', Rule::in(array_keys(Surat::STATUS))],
        ];
    }
}
