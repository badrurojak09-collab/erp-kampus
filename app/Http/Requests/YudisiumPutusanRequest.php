<?php

namespace App\Http\Requests;

use App\Models\Yudisium;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class YudisiumPutusanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(Yudisium::STATUS))],
            'tanggal_yudisium' => ['nullable', 'date'],
            'nomor_ijazah' => ['nullable', 'string', 'max:100'],
            'tanggal_ijazah' => ['nullable', 'date'],
            'gelar' => ['nullable', 'string', 'max:100'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'status',
            'tanggal_yudisium' => 'tanggal yudisium',
            'nomor_ijazah' => 'nomor ijazah',
            'tanggal_ijazah' => 'tanggal ijazah',
            'gelar' => 'gelar',
            'nomor_sk' => 'nomor SK',
            'catatan' => 'catatan',
        ];
    }
}
