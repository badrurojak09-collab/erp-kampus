<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SkorPendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminPmb() ?? false;
    }

    public function rules(): array
    {
        return [
            'skor_rapor' => ['nullable', 'required_with:skor_tes', 'numeric', 'min:0', 'max:100'],
            'skor_tes' => ['nullable', 'required_with:skor_rapor', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'skor_rapor' => 'skor rapor',
            'skor_tes' => 'skor tes',
        ];
    }
}
