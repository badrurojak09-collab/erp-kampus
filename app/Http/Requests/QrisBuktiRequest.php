<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QrisBuktiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() ?? false;
    }

    public function rules(): array
    {
        return [
            'bukti' => ['required', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'bukti.required' => 'Bukti pembayaran wajib diunggah.',
            'bukti.mimes' => 'Bukti harus berformat PNG, JPG, atau PDF.',
            'bukti.max' => 'Ukuran bukti maksimal 4 MB.',
        ];
    }
}
