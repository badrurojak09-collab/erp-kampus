<?php

namespace App\Http\Requests;

use App\Models\RiwayatPendidikan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RiwayatPendidikanRequest extends FormRequest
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
            'jenjang' => ['required', Rule::in(RiwayatPendidikan::JENJANG)],
            'jurusan' => ['required', 'string', 'max:100'],
            'institusi' => ['required', 'string', 'max:150'],
            'tahun_lulus' => ['required', 'integer', 'between:1950,2100'],
        ];
    }
}
