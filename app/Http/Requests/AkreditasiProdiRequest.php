<?php

namespace App\Http\Requests;

use App\Models\AkreditasiProdi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AkreditasiProdiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminPmb() || $this->user()?->isAdminSpmi();
    }

    public function rules(): array
    {
        return [
            'prodi_id' => ['required', 'integer', Rule::exists('prodi', 'id')->whereNull('deleted_at')],
            'peringkat' => ['required', Rule::in(array_keys(AkreditasiProdi::opsiPeringkat()))],
            'lembaga' => ['required', 'string', 'max:50'],
            'nomor_sk' => ['required', 'string', 'max:100'],
            'tanggal_sk' => ['required', 'date'],
            'masa_berlaku_akhir' => ['required', 'date', 'after:tanggal_sk'],
            'file_sk' => ['nullable', 'file', 'mimes:pdf', 'max:8192'],
            'status' => ['nullable', Rule::in(array_keys(AkreditasiProdi::opsiStatus()))],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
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
            'file_sk' => 'berkas SK',
        ];
    }
}
