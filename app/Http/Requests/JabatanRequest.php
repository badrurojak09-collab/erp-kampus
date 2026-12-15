<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JabatanRequest extends FormRequest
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
        $jabatan = $this->route('jabatan');

        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('jabatan', 'nama')->ignore($jabatan?->id)],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }
}
