<?php

namespace App\Http\Requests;

use App\Models\AnggotaPerpustakaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AnggotaPerpustakaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isPustakawan();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $anggota = $this->route('anggota');

        if ($anggota !== null) {
            return [
                'tanggal_daftar' => ['required', 'date'],
                'masa_berlaku' => ['nullable', 'date', 'after_or_equal:tanggal_daftar'],
                'status' => ['required', Rule::in(array_keys(AnggotaPerpustakaan::STATUS))],
                'catatan' => ['nullable', 'string', 'max:255'],
            ];
        }

        return [
            'tipe' => ['required', Rule::in(array_keys(AnggotaPerpustakaan::TIPE))],
            'mahasiswa_id' => ['nullable', 'required_if:tipe,mahasiswa', 'exists:mahasiswa,id'],
            'dosen_id' => ['nullable', 'required_if:tipe,dosen', 'exists:dosen,id'],
            'pegawai_id' => ['nullable', 'required_if:tipe,pegawai', 'exists:pegawai,id'],
            'tanggal_daftar' => ['required', 'date'],
            'masa_berlaku' => ['nullable', 'date', 'after_or_equal:tanggal_daftar'],
            'status' => ['nullable', Rule::in(array_keys(AnggotaPerpustakaan::STATUS))],
            'aktif' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->route('anggota') !== null) {
                    return;
                }

                $tipe = $this->input('tipe');
                $id = $this->input($tipe.'_id');

                $sudahAda = AnggotaPerpustakaan::query()
                    ->where('tipe', $tipe)
                    ->where($tipe.'_id', $id)
                    ->exists();

                if ($sudahAda) {
                    $validator->errors()->add('tipe', 'Orang ini sudah menjadi anggota perpustakaan.');
                }
            },
        ];
    }
}
