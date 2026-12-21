<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MbkmAktivitasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
            'file_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:4096'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal' => 'tanggal',
            'judul' => 'judul aktivitas',
            'deskripsi' => 'deskripsi',
            'file_bukti' => 'file bukti',
        ];
    }
}
