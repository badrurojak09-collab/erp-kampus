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
            'buku_id' => ['required', 'exists:buku,id'],
        ];
    }
}
