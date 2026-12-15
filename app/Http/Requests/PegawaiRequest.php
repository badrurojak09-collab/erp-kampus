<?php

namespace App\Http\Requests;

use App\Models\Pegawai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminSdm();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pegawai = $this->route('pegawai');

        return [
            'nip' => ['required', 'string', 'max:30', Rule::unique('pegawai', 'nip')->ignore($pegawai?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'status_kepegawaian' => ['required', Rule::in(array_keys(Pegawai::STATUS_KEPEGAWAIAN))],
            'tanggal_masuk' => ['required', 'date'],
            'unit_kerja_id' => ['nullable', 'exists:unit_kerja,id'],
            'jabatan_id' => ['nullable', 'exists:jabatan,id'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'atasan_id' => [
                'nullable',
                'exists:pegawai,id',
                Rule::notIn([$pegawai?->id]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nip' => 'NIP/NIDN',
            'jenis_kelamin' => 'jenis kelamin',
            'tanggal_lahir' => 'tanggal lahir',
            'status_kepegawaian' => 'status kepegawaian',
            'tanggal_masuk' => 'tanggal masuk',
            'unit_kerja_id' => 'unit kerja',
            'jabatan_id' => 'jabatan',
            'atasan_id' => 'atasan',
        ];
    }
}
