<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JenisCutiRequest extends FormRequest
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
        $jenis = $this->route('jenis_cuti');

        return [
            'kode' => ['required', 'string', 'max:20', Rule::unique('jenis_cuti', 'kode')->ignore($jenis?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'butuh_saldo' => ['boolean'],
        ];
    }
}
