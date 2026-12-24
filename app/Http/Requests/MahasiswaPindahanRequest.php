<?php

namespace App\Http\Requests;

use App\Models\MahasiswaPindahan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MahasiswaPindahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pengguna = $this->user();

        return $pengguna !== null
            && ($pengguna->isAdminAkademik() || $pengguna->isOperatorProdi());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pindahan = $this->route('pindahan');
        $baru = ! $pindahan instanceof MahasiswaPindahan;

        return [
            'nama' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'string', 'max:30'],
            'nisn' => ['required', 'string', 'max:30'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'no_hp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:100'],
            'alamat' => ['required', 'string', 'max:500'],

            'perguruan_tinggi_asal' => ['required', 'string', 'max:150'],
            'prodi_asal' => ['required', 'string', 'max:150'],
            'jenjang_asal' => ['required', 'string', 'max:20'],
            'nim_asal' => ['required', 'string', 'max:50'],
            'semester_asal' => ['required', 'integer', 'min:1', 'max:14'],
            'ipk_asal' => ['required', 'numeric', 'min:0', 'max:4'],
            'akreditasi_prodi_asal' => ['nullable', 'string', 'max:50'],

            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'alasan_pindah' => ['required', 'string', 'max:1000'],

            'transkrip' => [$baru ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'surat_pindah' => [$baru ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'akreditasi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transkrip.required' => 'Berkas transkrip nilai wajib diunggah.',
            'transkrip.mimes' => 'Berkas transkrip harus berformat PDF, JPG, atau PNG.',
            'transkrip.max' => 'Ukuran berkas transkrip maksimal 4 MB.',
            'surat_pindah.required' => 'Berkas surat pindah wajib diunggah.',
            'surat_pindah.mimes' => 'Berkas surat pindah harus berformat PDF, JPG, atau PNG.',
            'surat_pindah.max' => 'Ukuran berkas surat pindah maksimal 4 MB.',
            'akreditasi.mimes' => 'Berkas akreditasi harus berformat PDF, JPG, atau PNG.',
            'akreditasi.max' => 'Ukuran berkas akreditasi maksimal 4 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama lengkap',
            'nik' => 'NIK',
            'nisn' => 'NISN',
            'jenis_kelamin' => 'jenis kelamin',
            'tanggal_lahir' => 'tanggal lahir',
            'no_hp' => 'nomor HP',
            'email' => 'email',
            'alamat' => 'alamat',
            'perguruan_tinggi_asal' => 'perguruan tinggi asal',
            'prodi_asal' => 'program studi asal',
            'jenjang_asal' => 'jenjang asal',
            'nim_asal' => 'NIM asal',
            'semester_asal' => 'semester asal',
            'ipk_asal' => 'IPK asal',
            'akreditasi_prodi_asal' => 'akreditasi program studi asal',
            'prodi_id' => 'program studi tujuan',
            'angkatan' => 'angkatan',
            'tahun_akademik_id' => 'tahun akademik masuk',
            'alasan_pindah' => 'alasan pindah',
            'transkrip' => 'transkrip nilai',
            'surat_pindah' => 'surat pindah',
            'akreditasi' => 'akreditasi program studi asal',
        ];
    }
}
