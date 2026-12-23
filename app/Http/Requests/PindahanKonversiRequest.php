<?php

namespace App\Http\Requests;

use App\Models\BatasNilai;
use App\Models\MahasiswaPindahan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PindahanKonversiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pengguna = $this->user();

        return $pengguna !== null
            && ($pengguna->isAdminAkademik() || $pengguna->isOperatorProdi());
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('nilai_huruf')) {
            $this->merge([
                'nilai_huruf' => strtoupper(trim((string) $this->input('nilai_huruf'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pindahan = $this->route('pindahan');
        $prodiId = $pindahan instanceof MahasiswaPindahan ? $pindahan->prodi_id : 0;
        $hurufBaku = ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'];
        $hurufTersedia = array_values(array_unique(array_merge(
            $hurufBaku,
            BatasNilai::query()->pluck('huruf')->map(fn ($huruf) => strtoupper((string) $huruf))->all(),
        )));

        return [
            'mata_kuliah_asal' => ['required', 'string', 'max:150'],
            'kode_mk_asal' => ['nullable', 'string', 'max:50'],
            'sks_asal' => ['required', 'integer', 'min:1', 'max:8'],
            'nilai_asal' => ['nullable', 'string', 'max:5'],
            'nilai_angka_asal' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'mata_kuliah_id' => [
                'nullable',
                'integer',
                Rule::exists('mata_kuliah', 'id')->where(
                    fn ($query) => $query->where('prodi_id', $prodiId)->whereNull('deleted_at'),
                ),
            ],
            'sks_diakui' => ['nullable', 'integer', 'min:0', 'max:255'],
            'nilai_huruf' => ['nullable', 'string', 'max:5', Rule::in($hurufTersedia)],
            'nilai_angka' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('sks_asal') || $validator->errors()->has('sks_diakui')) {
                    return;
                }

                $sksAsal = (int) $this->input('sks_asal', 0);
                $nilaiDiakui = $this->input('sks_diakui');

                if ($nilaiDiakui !== null && $nilaiDiakui !== '' && (int) $nilaiDiakui > $sksAsal) {
                    $validator->errors()->add('sks_diakui', 'SKS diakui tidak boleh melebihi SKS asal.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mata_kuliah_id.exists' => 'Mata kuliah tujuan harus berasal dari program studi tujuan pengajuan.',
            'nilai_huruf.in' => 'Nilai huruf harus termasuk daftar batas nilai yang ada atau A/AB/B/BC/C/D/E.',
            'sks_asal.min' => 'SKS asal minimal 1.',
            'sks_asal.max' => 'SKS asal maksimal 8.',
            'nilai_angka.min' => 'Nilai angka minimal 0.',
            'nilai_angka.max' => 'Nilai angka maksimal 4.',
            'nilai_angka_asal.min' => 'Nilai angka asal minimal 0.',
            'nilai_angka_asal.max' => 'Nilai angka asal maksimal 4.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'mata_kuliah_asal' => 'mata kuliah asal',
            'kode_mk_asal' => 'kode mata kuliah asal',
            'sks_asal' => 'SKS asal',
            'nilai_asal' => 'nilai asal',
            'nilai_angka_asal' => 'nilai angka asal',
            'mata_kuliah_id' => 'mata kuliah tujuan',
            'sks_diakui' => 'SKS diakui',
            'nilai_huruf' => 'nilai huruf pengakuan',
            'nilai_angka' => 'nilai angka pengakuan',
            'keterangan' => 'keterangan',
        ];
    }
}
