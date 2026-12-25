<?php

namespace App\Http\Requests;

use App\Models\LkdKegiatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LkdKegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pengguna = $this->user();

        return $pengguna !== null
            && ($pengguna->isAdminAkademik()
                || $pengguna->isAdminSdm()
                || $pengguna->isOperatorProdi()
                || $pengguna->isDosen());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pengguna = $this->user();
        $hanyaDosen = $pengguna !== null
            && $pengguna->isDosen()
            && ! $pengguna->isAdminAkademik()
            && ! $pengguna->isAdminSdm()
            && ! $pengguna->isOperatorProdi();

        return [
            'dosen_id' => [$hanyaDosen ? 'nullable' : 'required', 'integer', 'exists:dosen,id'],
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'jenis' => ['required', Rule::in(array_keys(LkdKegiatan::JENIS))],
            'judul' => ['required', 'string', 'max:500'],
            'peran' => ['required', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'jumlah_sks' => ['required', 'numeric', 'min:0', 'max:24'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'dosen_id' => 'dosen',
            'tahun_akademik_id' => 'tahun akademik',
            'jenis' => 'jenis kegiatan',
            'judul' => 'judul kegiatan',
            'peran' => 'peran',
            'keterangan' => 'keterangan',
            'jumlah_sks' => 'jumlah SKS',
        ];
    }
}
