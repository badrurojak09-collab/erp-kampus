<?php

namespace App\Http\Requests;

use App\Models\WisudaPeserta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WisudaPesertaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'jumlah_tamu' => ['nullable', 'integer', 'min:0', 'max:10'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in(array_keys(WisudaPeserta::STATUS))],
        ];
    }

    public function attributes(): array
    {
        return [
            'jumlah_tamu' => 'jumlah tamu',
            'catatan' => 'catatan',
            'status' => 'status',
        ];
    }
}
