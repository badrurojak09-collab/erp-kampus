<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SkripsiRevisiFinalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'file_revisi_final' => ['required', 'file', 'mimes:pdf', 'max:8192'],
        ];
    }

    public function messages(): array
    {
        return [
            'file_revisi_final.mimes' => 'Revisi final harus berformat PDF.',
            'file_revisi_final.max' => 'Ukuran revisi final maksimal 8 MB.',
        ];
    }

    public function attributes(): array
    {
        return ['file_revisi_final' => 'file revisi final'];
    }
}
