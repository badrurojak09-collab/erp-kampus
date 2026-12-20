<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SkripsiJudulRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'dosen_pembimbing1_id' => ['required', 'integer', 'exists:dosen,id'],
            'dosen_pembimbing2_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'dosen_penguji1_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'dosen_penguji2_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'dosen_penguji3_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'dosen_pembimbing1_id' => 'pembimbing 1',
            'dosen_pembimbing2_id' => 'pembimbing 2',
            'dosen_penguji1_id' => 'penguji 1',
            'dosen_penguji2_id' => 'penguji 2',
            'dosen_penguji3_id' => 'penguji 3',
            'catatan' => 'catatan',
        ];
    }
}
