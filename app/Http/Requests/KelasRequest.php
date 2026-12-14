<?php

namespace App\Http\Requests;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Rules\JadwalKelasTidakBentrok;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminAkademik() || $this->user()?->isOperatorProdi();
    }

    public function rules(): array
    {
        $kelas = $this->route('kelas');

        return [
            'mata_kuliah_id' => [
                'required',
                'integer',
                'exists:mata_kuliah,id',
                Rule::unique('kelas', 'mata_kuliah_id')
                    ->where(fn ($query) => $query
                        ->where('tahun_akademik_id', $this->input('tahun_akademik_id'))
                        ->where('kode_kelas', $this->input('kode_kelas')))
                    ->whereNull('deleted_at')
                    ->ignore($kelas),
            ],
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'dosen_id' => ['required', 'integer', 'exists:dosen,id'],
            'kode_kelas' => ['required', 'string', 'max:5'],
            'ruang' => ['required', 'string', 'max:50'],
            'hari' => ['required', Rule::in(array_keys(Kelas::HARI))],
            'jam_mulai' => ['required', 'date_format:H:i', new JadwalKelasTidakBentrok('dosen'), new JadwalKelasTidakBentrok('ruang')],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:200'],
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

                $mataKuliah = MataKuliah::find($this->integer('mata_kuliah_id'));
                $pengguna = $this->user();

                if ($mataKuliah && $pengguna?->isOperatorProdi() && $pengguna->prodi_id !== $mataKuliah->prodi_id) {
                    $validator->errors()->add('mata_kuliah_id', 'Anda hanya dapat mengelola kelas untuk prodi Anda sendiri.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'mata_kuliah_id' => 'mata kuliah',
            'tahun_akademik_id' => 'tahun akademik',
            'dosen_id' => 'dosen pengampu',
            'kode_kelas' => 'kode kelas',
            'ruang' => 'ruang',
            'hari' => 'hari',
            'jam_mulai' => 'jam mulai',
            'jam_selesai' => 'jam selesai',
            'kapasitas' => 'kapasitas',
        ];
    }
}
