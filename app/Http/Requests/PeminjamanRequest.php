<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeminjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isPustakawan();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'anggota_id' => ['required', 'exists:anggota_perpustakaan,id'],
            'buku_id' => ['nullable', 'required_without_all:kode_inventaris,eksemplar_id', 'exists:buku,id'],
            'eksemplar_id' => ['nullable', 'exists:eksemplar_buku,id'],
            'kode_inventaris' => ['nullable', 'string', 'max:60'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'buku_id.required_without_all' => 'Pilih buku atau masukkan kode inventaris eksemplar.',
        ];
    }
}
