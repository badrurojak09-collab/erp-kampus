<?php

namespace App\Http\Requests;

use App\Models\CmsStatistik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsStatistikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'nilai' => ['nullable', 'string', 'max:50'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'keterangan' => ['nullable', 'string', 'max:160'],
            'sumber' => ['required', Rule::in(array_keys(CmsStatistik::SUMBER))],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }
}
