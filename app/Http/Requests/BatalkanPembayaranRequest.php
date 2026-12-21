<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BatalkanPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminKeuangan() ?? false;
    }

    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['catatan' => 'alasan pembatalan'];
    }
}
