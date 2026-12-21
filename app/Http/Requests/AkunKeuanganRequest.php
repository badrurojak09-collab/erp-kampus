<?php

namespace App\Http\Requests;

use App\Models\AkunKeuangan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AkunKeuanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminKeuangan() ?? false;
    }

    public function rules(): array
    {
        $akun = $this->route('akun');
        $id = $akun instanceof AkunKeuangan ? $akun->id : null;

        return [
            'kode' => ['required', 'string', 'max:20', Rule::unique('akun_keuangan', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:120'],
            'tipe' => ['required', Rule::in(array_keys(AkunKeuangan::TIPE))],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }
}
