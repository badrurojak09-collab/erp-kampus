<?php

namespace App\Http\Requests;

use App\Models\PengaturanPmb;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengaturanPmbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminPmb() ?? false;
    }

    public function rules(): array
    {
        return [
            'bobot_rapor' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_tes' => ['required', 'numeric', 'min:0', 'max:100'],
            'mode_kuota' => ['nullable', Rule::in(array_keys(PengaturanPmb::MODE_KUOTA))],
            'rasio_dosen_mahasiswa' => ['nullable', 'integer', 'min:1', 'max:100'],
            'persen_cadangan' => ['nullable', 'integer', 'min:0', 'max:100'],
            'kuota_prodi' => ['nullable', 'array'],
            'kuota_prodi.*.daya_tampung' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'kuota_prodi.*.kuota' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'daftar_ulang_mulai' => ['nullable', 'date'],
            'daftar_ulang_selesai' => ['nullable', 'date', 'required_with:daftar_ulang_mulai', 'after_or_equal:daftar_ulang_mulai'],
            'biaya_daftar_ulang' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $rapor = (float) $this->input('bobot_rapor', 0);
                $tes = (float) $this->input('bobot_tes', 0);

                if (abs(($rapor + $tes) - 100) > 0.01) {
                    $validator->errors()->add('bobot_tes', 'Jumlah bobot rapor dan bobot tes harus 100.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'bobot_rapor' => 'bobot rapor',
            'bobot_tes' => 'bobot tes',
            'mode_kuota' => 'mode kuota',
            'rasio_dosen_mahasiswa' => 'rasio dosen:mahasiswa',
            'persen_cadangan' => 'persen cadangan',
            'kuota_prodi' => 'kuota prodi',
            'kuota_prodi.*.daya_tampung' => 'daya tampung prodi',
            'kuota_prodi.*.kuota' => 'kuota prodi',
            'daftar_ulang_mulai' => 'tanggal mulai daftar ulang',
            'daftar_ulang_selesai' => 'tanggal selesai daftar ulang',
            'biaya_daftar_ulang' => 'biaya daftar ulang',
        ];
    }
}
