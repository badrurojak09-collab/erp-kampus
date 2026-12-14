<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class KomponenNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'bobot' => ['required', 'array'],
            'bobot.*' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $total = round(array_sum(array_map('floatval', $this->input('bobot'))), 2);

                if (abs($total - 100) > 0.01) {
                    $validator->errors()->add('bobot', 'Total bobot komponen nilai harus 100%. Total saat ini '.$total.'%.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'bobot' => 'bobot',
            'bobot.*' => 'bobot komponen',
        ];
    }
}
