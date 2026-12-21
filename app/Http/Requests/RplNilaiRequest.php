<?php

namespace App\Http\Requests;

use App\Models\RplMataKuliah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RplNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nilai_angka' => ['required', 'numeric', 'min:0', 'max:100'],
            'rekomendasi' => ['required', Rule::in(array_keys(RplMataKuliah::REKOMENDASI))],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nilai_angka' => 'nilai angka',
            'rekomendasi' => 'rekomendasi',
            'catatan' => 'catatan',
        ];
    }
}
