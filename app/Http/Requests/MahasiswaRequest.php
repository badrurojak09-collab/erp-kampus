<?php

namespace App\Http\Requests;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MahasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function rules(): array
    {
        $mahasiswa = $this->route('mahasiswa');

        return [
            'nim' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mahasiswa', 'nim')->ignore($mahasiswa),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'string', 'max:32'],
            'nisn' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'angkatan' => ['required', 'integer', 'digits:4', 'between:2000,'.(date('Y') + 1)],
            'jenis_kelamin' => ['required', Rule::in(array_keys(Mahasiswa::JENIS_KELAMIN))],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'status' => ['required', Rule::in(array_keys(Mahasiswa::STATUS))],
            'blok_akademik_id' => ['nullable', 'integer', 'exists:blok_akademik,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda + dan -.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nim' => 'NIM',
            'nama' => 'nama mahasiswa',
            'nik' => 'NIK',
            'nisn' => 'NISN',
            'alamat' => 'alamat',
            'prodi_id' => 'program studi',
            'angkatan' => 'angkatan',
            'jenis_kelamin' => 'jenis kelamin',
            'tanggal_lahir' => 'tanggal lahir',
            'no_hp' => 'nomor HP',
            'status' => 'status',
        ];
    }
}
