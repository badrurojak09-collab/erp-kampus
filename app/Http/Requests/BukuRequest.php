<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BukuRequest extends FormRequest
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
        $buku = $this->route('buku');

        return [
            'judul' => ['required', 'string', 'max:200'],
            'pengarang' => ['required', 'string', 'max:150'],
            'penerbit' => ['nullable', 'string', 'max:150'],
            'tahun' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'isbn' => ['nullable', 'string', 'max:20', Rule::unique('buku', 'isbn')->ignore($buku?->id)],
            'edisi' => ['nullable', 'string', 'max:60'],
            'bahasa' => ['nullable', 'string', 'max:40'],
            'kategori_buku_id' => ['nullable', 'integer', 'exists:kategori_buku,id'],
            'kategori' => ['nullable', 'string', 'max:60'],
            'lokasi_rak' => ['nullable', 'string', 'max:80'],
            'jumlah_salinan' => ['required', 'integer', 'min:1', 'max:1000'],
            'sinopsis' => ['nullable', 'string', 'max:2000'],
            'cover' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_cover' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover.image' => 'Cover buku harus berupa berkas gambar.',
            'cover.mimes' => 'Cover buku harus berformat JPG, PNG, atau WEBP.',
            'cover.max' => 'Ukuran cover buku maksimal 2 MB.',
        ];
    }
}
