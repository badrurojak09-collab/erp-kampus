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
            'kategori' => ['nullable', 'string', 'max:60'],
            'jumlah_salinan' => ['required', 'integer', 'min:1', 'max:1000'],
            'sinopsis' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
