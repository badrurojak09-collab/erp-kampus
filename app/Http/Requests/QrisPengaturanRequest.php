<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QrisPengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminKeuangan() ?? false;
    }

    public function rules(): array
    {
        return [
            'qris_gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_qris_gambar' => ['nullable', 'boolean'],
            'qris_nama_merchant' => ['nullable', 'string', 'max:150'],
            'qris_nmid' => ['nullable', 'string', 'max:50'],
            'qris_catatan' => ['nullable', 'string', 'max:500'],
            'qris_aktif' => ['nullable', 'boolean'],
            'qris_batas_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
        ];
    }

    public function messages(): array
    {
        return [
            'qris_gambar.mimes' => 'Gambar QRIS harus berformat PNG atau JPG.',
            'qris_gambar.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'qris_gambar' => 'gambar QRIS',
            'qris_nama_merchant' => 'nama merchant',
            'qris_nmid' => 'NMID',
            'qris_catatan' => 'catatan pembayaran',
            'qris_aktif' => 'status QRIS aktif',
            'qris_batas_jam' => 'batas waktu pembayaran',
        ];
    }
}
