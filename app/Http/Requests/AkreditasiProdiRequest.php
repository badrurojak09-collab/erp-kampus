<?php

namespace App\Http\Requests;

use App\Models\AkreditasiProdi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AkreditasiProdiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminPmb() ?? false;
    }

    public function rules(): array
    {
        $akreditasi = $this->route('akreditasi');

        return [
            'prodi_id' => [
                'required',
                'integer',
                Rule::exists('prodi', 'id')->whereNull('deleted_at'),
                Rule::unique('akreditasi_prodi', 'prodi_id')->ignore($akreditasi),
            ],
            'peringkat' => ['required', Rule::in(AkreditasiProdi::PERINGKAT)],
            'lembaga' => ['required', 'string', 'max:50'],
            'nomor_sk' => ['required', 'string', 'max:100'],
            'tanggal_sk' => ['required', 'date'],
            'masa_berlaku_akhir' => ['required', 'date', 'after:tanggal_sk'],
        ];
    }

    public function messages(): array
    {
        return [
            'prodi_id.unique' => 'Program studi ini sudah punya data akreditasi. Ubah data yang sudah ada.',
        ];
    }

    public function attributes(): array
    {
        return [
            'prodi_id' => 'program studi',
            'peringkat' => 'peringkat akreditasi',
            'lembaga' => 'lembaga akreditasi',
            'nomor_sk' => 'nomor SK',
            'tanggal_sk' => 'tanggal SK',
            'masa_berlaku_akhir' => 'masa berlaku akhir',
        ];
    }
}
