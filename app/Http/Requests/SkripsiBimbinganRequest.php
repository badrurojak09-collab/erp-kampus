<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SkripsiBimbinganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'dosen_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'tanggal' => ['required', 'date'],
            'bab_topik' => ['required', 'string', 'max:255'],
            'catatan_mahasiswa' => ['nullable', 'string', 'max:2000'],
            'file_konsultasi' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'file_konsultasi.mimes' => 'File konsultasi harus berformat PDF, DOC, atau DOCX.',
            'file_konsultasi.max' => 'Ukuran file konsultasi maksimal 4 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'dosen_id' => 'dosen',
            'tanggal' => 'tanggal',
            'bab_topik' => 'bab/topik',
            'catatan_mahasiswa' => 'catatan mahasiswa',
            'file_konsultasi' => 'file konsultasi',
        ];
    }
}
