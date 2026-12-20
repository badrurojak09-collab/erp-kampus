<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RevisiNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nilai_id' => ['required', 'integer', 'exists:nilai,id'],
            'nilai_baru' => ['required', 'numeric', 'min:0', 'max:100'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nilai_id' => 'nilai',
            'nilai_baru' => 'nilai baru',
            'alasan' => 'alasan revisi',
        ];
    }
}
