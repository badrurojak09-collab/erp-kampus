<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminSdm()
            || ($this->user()->isDosen() && $this->user()->pegawai_id !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pegawai_id' => ['nullable', 'exists:pegawai,id'],
            'jenis_cuti_id' => ['required', 'exists:jenis_cuti,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
