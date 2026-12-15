<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PengaturanPerpustakaanRequest extends FormRequest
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
            'denda_per_hari' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'maks_pinjam' => ['required', 'integer', 'min:1', 'max:50'],
            'lama_pinjam_hari' => ['required', 'integer', 'min:1', 'max:365'],
        ];
    }
}
