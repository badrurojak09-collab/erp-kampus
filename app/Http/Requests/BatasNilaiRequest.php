<?php

namespace App\Http\Requests;

use App\Models\BatasNilai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BatasNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() ?? false;
    }

    public function rules(): array
    {
        return [
            'batas' => ['required', 'array'],
            'batas.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot' => ['required', 'array'],
            'bobot.*' => ['required', 'numeric', 'min:0', 'max:4'],
            'kehadiran_minimal' => ['nullable', 'numeric', 'min:0', 'max:100'],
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

                $batas = $this->input('batas');
                $sebelumnya = 101.0;

                foreach (BatasNilai::orderByDesc('batas_bawah')->pluck('huruf') as $huruf) {
                    $nilai = (float) ($batas[$huruf] ?? 0);

                    if ($nilai >= $sebelumnya) {
                        $validator->errors()->add('batas', 'Batas nilai harus menurun dari huruf A ke E.');

                        return;
                    }

                    $sebelumnya = $nilai;
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'batas' => 'batas nilai',
            'bobot' => 'bobot IP',
            'kehadiran_minimal' => 'persentase kehadiran minimal',
        ];
    }
}
