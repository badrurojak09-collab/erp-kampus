<?php

namespace App\Http\Requests;

use App\Models\JenisTagihan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JenisTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminKeuangan();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $jenis = $this->route('jenis_tagihan');

        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('jenis_tagihan', 'kode')->ignore($jenis?->id),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(array_keys(JenisTagihan::KATEGORI))],
            'denda_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'denda_nominal' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode',
            'nama' => 'nama',
            'kategori' => 'kategori',
            'denda_persen' => 'denda persen',
            'denda_nominal' => 'denda nominal',
        ];
    }
}
