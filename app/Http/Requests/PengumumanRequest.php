<?php

namespace App\Http\Requests;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminUmum();
    }

    protected function prepareForValidation(): void
    {
        $data = $this->validationData();

        foreach (['fakultas_ids', 'prodi_ids', 'kelas_ids'] as $kunci) {
            $nilai = $data[$kunci] ?? [];
            if (is_string($nilai) || is_numeric($nilai)) {
                $nilai = [$nilai];
            }
            $this->merge([
                $kunci => array_values(array_filter(
                    (array) $nilai,
                    fn ($item) => $item !== null && $item !== '',
                )),
            ]);
        }

        // Format lama: field `target` dikirim langsung.
        if (array_key_exists('target', $data) && $data['target'] !== null && $data['target'] !== '') {
            $target = (string) $data['target'];

            if ($target === 'semua') {
                $this->merge(['semua' => true]);
            }

            if ($target === 'prodi' && ! empty($data['target_prodi_id'])) {
                $prodiIds = (array) $this->input('prodi_ids', []);
                $prodiIds[] = (int) $data['target_prodi_id'];
                $this->merge(['prodi_ids' => array_values(array_unique($prodiIds))]);
            }

            return;
        }

        // Format baru: form multi target (fakultas, prodi, kelas, peran).
        if ($this->boolean('semua')) {
            $this->merge(['target' => 'semua']);

            return;
        }

        $jenis = [];

        if (! empty($this->input('fakultas_ids', []))) {
            $jenis[] = 'fakultas';
        }
        if (! empty($this->input('prodi_ids', []))) {
            $jenis[] = 'prodi';
        }
        if (! empty($this->input('kelas_ids', []))) {
            $jenis[] = 'kelas';
        }
        if (! empty($this->input('target_peran'))) {
            $jenis[] = 'peran';
        }

        $target = match (count($jenis)) {
            0 => 'kosong',
            1 => $jenis[0],
            default => 'multi',
        };

        $this->merge(['target' => $target]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'isi' => ['required', 'string', 'min:5', 'max:5000'],
            'target' => ['required', Rule::in(['semua', 'peran', 'prodi', 'fakultas', 'kelas', 'multi'])],
            'semua' => ['nullable', 'boolean'],
            'target_peran' => ['nullable', Rule::in(array_keys(User::LABEL_PERAN))],
            'target_prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'fakultas_ids' => ['nullable', 'array'],
            'fakultas_ids.*' => ['integer', 'exists:fakultas,id'],
            'prodi_ids' => ['nullable', 'array'],
            'prodi_ids.*' => ['integer', 'exists:prodi,id'],
            'kelas_ids' => ['nullable', 'array'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_berakhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(array_keys(Pengumuman::STATUS))],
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

                if ($this->input('target') === 'peran' && empty($this->input('target_peran'))) {
                    $validator->errors()->add('target_peran', 'Pilih peran tujuan.');
                }

                if ($this->input('target') === 'prodi'
                    && empty($this->input('prodi_ids'))
                    && empty($this->input('target_prodi_id'))) {
                    $validator->errors()->add('target_prodi_id', 'Pilih minimal satu program studi.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'target.in' => 'Pilih minimal satu target pembaca.',
        ];
    }
}
