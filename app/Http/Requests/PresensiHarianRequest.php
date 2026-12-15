<?php

namespace App\Http\Requests;

use App\Models\PresensiPegawai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PresensiHarianRequest extends FormRequest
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
        return [
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'presensi' => ['array'],
            'presensi.*.pegawai_id' => ['required', 'exists:pegawai,id'],
            'presensi.*.status' => ['required', Rule::in(array_keys(PresensiPegawai::STATUS))],
            'presensi.*.jam_masuk' => ['nullable', 'date_format:H:i'],
            'presensi.*.jam_pulang' => ['nullable', 'date_format:H:i'],
        ];
    }
}
