<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CmsProdiTampilRequest extends FormRequest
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
            'is_tampil' => ['nullable', 'boolean'],
            'is_unggulan' => ['nullable', 'boolean'],
            'deskripsi_singkat' => ['nullable', 'string', 'max:500'],
            'gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gambar.max' => 'Ukuran gambar program studi maksimal 2 MB.',
            'gambar.mimes' => 'Gambar harus berformat JPG, PNG, atau WEBP.',
        ];
    }
}
