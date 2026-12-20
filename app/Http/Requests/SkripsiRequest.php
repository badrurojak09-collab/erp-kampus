<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SkripsiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'judul' => ['required', 'string', 'min:5', 'max:500'],
            'judul_en' => ['nullable', 'string', 'max:500'],
            'bidang' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tahun_akademik_id' => 'tahun akademik',
            'judul' => 'judul',
            'judul_en' => 'judul bahasa Inggris',
            'bidang' => 'bidang/topik',
        ];
    }
}
