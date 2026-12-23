<?php

namespace App\Http\Requests;

use App\Models\CmsArtikel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsArtikelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipe' => ['required', Rule::in(array_keys(CmsArtikel::TIPE))],
            'judul' => ['required', 'string', 'max:200'],
            'ringkasan' => ['nullable', 'string', 'max:400'],
            'isi' => ['required', 'string', 'max:30000'],
            'gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar' => ['nullable', 'boolean'],
            'tanggal_publikasi' => ['required', 'date'],
            'tanggal_acara' => ['nullable', 'date'],
            'waktu_acara' => ['nullable', 'string', 'max:50'],
            'lokasi' => ['nullable', 'string', 'max:180'],
            'is_unggulan' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(array_keys(CmsArtikel::STATUS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
            'gambar.mimes' => 'Gambar harus berformat JPG, PNG, atau WEBP.',
        ];
    }
}
