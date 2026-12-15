<?php

namespace App\Http\Requests;

use App\Models\AkreditasiProdi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AkreditasiInstitusiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminPmb() ?? false;
    }

    public function rules(): array
    {
        return [
            'peringkat' => ['required', Rule::in(AkreditasiProdi::PERINGKAT)],
            'lembaga' => ['required', 'string', 'max:50'],
            'nomor_sk' => ['required', 'string', 'max:100'],
            'tanggal_sk' => ['required', 'date'],
            'masa_berlaku_akhir' => ['required', 'date', 'after:tanggal_sk'],
        ];
    }

    public function attributes(): array
    {
        return [
            'peringkat' => 'peringkat akreditasi',
            'lembaga' => 'lembaga akreditasi',
            'nomor_sk' => 'nomor SK',
            'tanggal_sk' => 'tanggal SK',
            'masa_berlaku_akhir' => 'masa berlaku akhir',
        ];
    }
}
