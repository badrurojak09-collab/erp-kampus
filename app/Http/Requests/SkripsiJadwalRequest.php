<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SkripsiJadwalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tanggal_sidang' => ['required', 'date'],
            'jam_sidang' => ['required', 'date_format:H:i'],
            'ruang_sidang' => ['required', 'string', 'max:150'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_sidang' => 'tanggal sidang',
            'jam_sidang' => 'jam sidang',
            'ruang_sidang' => 'ruang sidang',
        ];
    }
}
