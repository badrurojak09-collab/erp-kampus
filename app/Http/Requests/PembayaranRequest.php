<?php

namespace App\Http\Requests;

use App\Models\Pembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminKeuangan();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nomor_referensi' => ['required', 'string', 'max:50'],
            'metode' => ['required', Rule::in(array_keys(Pembayaran::METODE))],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'bukti' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nomor_referensi' => 'nomor referensi',
            'metode' => 'metode pembayaran',
            'tanggal_bayar' => 'tanggal bayar',
            'nominal' => 'nominal',
            'catatan' => 'catatan',
            'bukti' => 'bukti pembayaran',
        ];
    }
}
