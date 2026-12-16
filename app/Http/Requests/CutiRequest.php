<?php

namespace App\Http\Requests;

use App\Models\JenisCuti;
use App\Models\PengaturanSistem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class CutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminSdm()
            || ($this->user()->isDosen() && $this->user()->pegawai_id !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pegawai_id' => ['nullable', 'exists:pegawai,id'],
            'jenis_cuti_id' => ['required', 'exists:jenis_cuti,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'dokumen' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'surat_dokter' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function ($validator) {
                $jenis = $this->jenisCuti();

                if ($jenis === null) {
                    return;
                }

                if ($jenis->butuhDokumen()
                    && ! $this->hasFile('dokumen')
                    && ! $this->hasFile('surat_dokter')
                    && ! $validator->errors()->hasAny(['dokumen', 'surat_dokter'])) {
                    $validator->errors()->add(
                        'dokumen',
                        $jenis->butuhSuratDokter()
                            ? 'Surat dokter wajib diunggah untuk cuti sakit.'
                            : 'Surat dokter atau surat keterangan lahir wajib diunggah untuk cuti melahirkan.',
                    );
                }

                if (! $jenis->adalahMelahirkan()) {
                    return;
                }

                if ($validator->errors()->has('tanggal_mulai') || $validator->errors()->has('tanggal_selesai')) {
                    return;
                }

                $mulai = Carbon::parse($this->input('tanggal_mulai'));
                $selesai = Carbon::parse($this->input('tanggal_selesai'));
                $hari = (int) $mulai->diffInDays($selesai) + 1;
                $maks = max(30, (int) (PengaturanSistem::aktif()->cuti_melahirkan_maks_hari ?? 180));

                if ($hari > $maks) {
                    $validator->errors()->add(
                        'tanggal_selesai',
                        'Cuti melahirkan maksimal '.$maks.' hari (durasi pengajuan '.$hari.' hari).',
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'dokumen.required' => 'Dokumen pendukung wajib diunggah untuk jenis cuti ini.',
            'dokumen.mimes' => 'Dokumen harus berformat PDF, JPG, JPEG, atau PNG.',
            'dokumen.max' => 'Ukuran dokumen maksimal 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'pegawai_id' => 'pegawai',
            'jenis_cuti_id' => 'jenis cuti',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'alasan' => 'alasan',
            'dokumen' => 'dokumen pendukung',
            'surat_dokter' => 'surat dokter',
        ];
    }

    private function jenisCuti(): ?JenisCuti
    {
        $id = $this->integer('jenis_cuti_id');

        return $id > 0 ? JenisCuti::find($id) : null;
    }
}
