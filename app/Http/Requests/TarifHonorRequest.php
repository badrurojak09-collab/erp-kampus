<?php

namespace App\Http\Requests;

use App\Models\TarifHonor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TarifHonorRequest extends FormRequest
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
            'dasar' => ['required', Rule::in(array_keys(TarifHonor::DASAR))],
            'nominal' => ['required', 'numeric', 'min:0'],
        ];
    }
}
