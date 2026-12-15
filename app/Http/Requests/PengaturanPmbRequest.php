<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'daftar_ulang_mulai' => 'tanggal mulai daftar ulang',
            'daftar_ulang_selesai' => 'tanggal selesai daftar ulang',
            'biaya_daftar_ulang' => 'biaya daftar ulang',
        ];
    }
}
