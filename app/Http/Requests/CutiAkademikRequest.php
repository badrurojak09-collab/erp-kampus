<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CutiAkademikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'mahasiswa_id' => ['nullable', 'integer', 'exists:mahasiswa,id'],
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'lampiran.mimes' => 'Lampiran harus berformat PDF, JPG, JPEG, atau PNG.',
            'lampiran.max' => 'Ukuran lampiran maksimal 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'mahasiswa_id' => 'mahasiswa',
            'tahun_akademik_id' => 'tahun akademik',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'alasan' => 'alasan',
            'nomor_sk' => 'nomor SK',
            'lampiran' => 'lampiran',
        ];
    }
}
