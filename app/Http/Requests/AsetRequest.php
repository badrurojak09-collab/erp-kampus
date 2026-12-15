<?php

namespace App\Http\Requests;

use App\Models\Aset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsetRequest extends FormRequest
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
        $aset = $this->route('aset');

        return [
            'kode_aset' => ['required', 'string', 'max:30', Rule::unique('aset', 'kode_aset')->ignore($aset?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:60'],
            'lokasi' => ['required', 'string', 'max:100'],
            'penanggung_jawab' => ['nullable', 'string', 'max:100'],
            'tanggal_perolehan' => ['required', 'date'],
            'harga_perolehan' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'kondisi' => ['required', Rule::in(array_keys(Aset::KONDISI))],
            'status' => ['required', Rule::in(array_keys(Aset::STATUS))],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
