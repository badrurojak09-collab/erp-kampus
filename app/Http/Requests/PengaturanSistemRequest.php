<?php

namespace App\Http\Requests;

use App\Services\BlokAkademikService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengaturanSistemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'nama_institusi' => ['required', 'string', 'max:150'],
            'jenis_perguruan_tinggi' => ['required', Rule::in(array_keys((array) config('sistem.jenis', [])))],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:1024'],
            'hapus_logo' => ['nullable', 'boolean'],
            'format_nim' => ['required', 'string', 'max:50', 'regex:/\{urut\}/'],
            'pertemuan_per_semester' => ['nullable', 'integer', 'min:1', 'max:60'],
            'cuti_melahirkan_maks_hari' => ['nullable', 'integer', 'min:30', 'max:365'],
            'kehadiran_minimal' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ambang_peringatan_absen' => ['nullable', 'integer', 'min:0', 'max:100'],
            'ambang_kemiripan_tugas' => ['nullable', 'integer', 'min:0', 'max:100'],
            'tampilkan_kemiripan_mahasiswa' => ['nullable', 'boolean'],
            'tahun_akademik_id' => ['nullable', 'integer', 'exists:tahun_akademik,id'],
            'denda_perpustakaan' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'bkd_sks_pembimbing1' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'bkd_sks_pembimbing2' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'bkd_sks_penguji' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'bkd_sks_tugas' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'google_drive_kredensial' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (trim((string) $value) === '') {
                        return;
                    }

                    $data = json_decode((string) $value, true);

                    if (! is_array($data) || empty($data['client_email']) || empty($data['private_key'])) {
                        $fail('Kunci service account Google Drive harus berupa JSON yang memuat client_email dan private_key.');
                    }
                },
            ],
            'google_drive_shared_drive_id' => ['nullable', 'string', 'max:100'],
            'unggahan_drive' => ['nullable', 'boolean'],
            'hapus_google_drive' => ['nullable', 'boolean'],
            'tema_aksen' => ['nullable', Rule::in(array_keys((array) config('tema.pilihan', [])))],
            'feeder_url' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $url = trim((string) $value);

                    if ($url !== '' && ! preg_match('#^https?://.+#i', $url)) {
                        $fail('URL endpoint Feeder harus diawali http:// atau https://.');
                    }
                },
            ],
            'feeder_kode_pt' => ['nullable', 'string', 'max:30'],
            'feeder_username' => ['nullable', 'string', 'max:100'],
            'feeder_password' => ['nullable', 'string', 'max:500'],
            'feeder_aktif' => ['nullable', 'boolean'],
            'hapus_feeder_password' => ['nullable', 'boolean'],
            'mode_blok' => ['nullable', Rule::in(array_keys(BlokAkademikService::MODE))],
            'templat_surat' => ['nullable', Rule::in(array_keys((array) config('dokumen.templat_surat', [])))],
            'templat_keuangan' => ['nullable', Rule::in(array_keys((array) config('dokumen.templat_keuangan', [])))],
            'dokumen_tampilkan_logo' => ['nullable', 'boolean'],
            'dokumen_warna_aksen' => ['nullable', Rule::in(array_keys((array) config('dokumen.aksen', [])))],
            'dokumen_footer' => ['nullable', 'string', 'max:300'],
            'qris_gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_qris_gambar' => ['nullable', 'boolean'],
            'qris_nama_merchant' => ['nullable', 'string', 'max:150'],
            'qris_nmid' => ['nullable', 'string', 'max:50'],
            'qris_catatan' => ['nullable', 'string', 'max:500'],
            'qris_aktif' => ['nullable', 'boolean'],
            'qris_batas_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
            'nama_perpustakaan' => ['nullable', 'string', 'max:150'],
            'nama_kepala_pustakawan' => ['nullable', 'string', 'max:150'],
            'lama_pinjam_default' => ['nullable', 'integer', 'min:1', 'max:365'],
            'maks_eksemplar_per_anggota' => ['nullable', 'integer', 'min:1', 'max:50'],
            'maks_perpanjangan_perpustakaan' => ['nullable', 'integer', 'min:0', 'max:20'],
            'denda_maksimal_perpustakaan' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'blokir_denda_melebihi' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'blokir_terlambat_hari' => ['nullable', 'integer', 'min:0', 'max:365'],
            'repositori_ukuran_maks_mb' => ['nullable', 'integer', 'min:1', 'max:100'],
            'repositori_publik_beranda' => ['nullable', 'boolean'],
            'obe_ambang_ketercapaian' => ['nullable', 'integer', 'min:0', 'max:100'],
            'obe_tampilkan_capaian_mahasiswa' => ['nullable', 'boolean'],
            'obe_nilai_a_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'obe_nilai_b_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'obe_nilai_c_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'obe_nilai_d_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'dashboard_gaya_kaca' => ['nullable', 'boolean'],
            'dashboard_kaca_tingkat' => ['nullable', Rule::in(['halus', 'penuh'])],
        ];
    }

    public function messages(): array
    {
        return [
            'format_nim.regex' => 'Format NIM harus memuat penanda {urut}.',
            'logo.max' => 'Ukuran logo maksimal 1 MB.',
            'logo.mimes' => 'Logo harus berformat JPG atau PNG.',
            'qris_gambar.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
            'qris_gambar.mimes' => 'Gambar QRIS harus berformat JPG atau PNG.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_institusi' => 'nama institusi',
            'jenis_perguruan_tinggi' => 'jenis perguruan tinggi',
            'alamat' => 'alamat',
            'telepon' => 'telepon',
            'email' => 'email',
            'logo' => 'logo',
            'format_nim' => 'format NIM',
            'pertemuan_per_semester' => 'default jumlah pertemuan per semester',
            'cuti_melahirkan_maks_hari' => 'batas hari cuti melahirkan',
            'kehadiran_minimal' => 'persentase kehadiran minimal',
            'ambang_peringatan_absen' => 'ambang peringatan absen',
            'tahun_akademik_id' => 'tahun akademik aktif',
            'denda_perpustakaan' => 'default tarif denda perpustakaan',
            'bkd_sks_pembimbing1' => 'bobot SKS pembimbing utama',
            'bkd_sks_pembimbing2' => 'bobot SKS pembimbing pendamping',
            'bkd_sks_penguji' => 'bobot SKS penguji sidang',
            'bkd_sks_tugas' => 'bobot SKS tugas tambahan',
            'google_drive_kredensial' => 'kunci service account Google Drive',
            'google_drive_shared_drive_id' => 'ID shared drive Google Drive',
            'tema_aksen' => 'tema tampilan',
            'feeder_url' => 'URL endpoint Feeder',
            'feeder_kode_pt' => 'kode PT',
            'feeder_username' => 'username Feeder',
            'feeder_password' => 'password Feeder',
            'feeder_aktif' => 'status aktif Feeder',
            'mode_blok' => 'mode sistem blok',
            'templat_surat' => 'templat surat',
            'templat_keuangan' => 'templat kuitansi dan invoice',
            'dokumen_tampilkan_logo' => 'tampilkan logo di dokumen',
            'dokumen_warna_aksen' => 'warna aksen dokumen',
            'dokumen_footer' => 'teks footer dokumen',
            'qris_gambar' => 'gambar QRIS',
            'qris_nama_merchant' => 'nama merchant',
            'qris_nmid' => 'NMID',
            'qris_catatan' => 'catatan pembayaran QRIS',
            'qris_aktif' => 'status QRIS aktif',
            'qris_batas_jam' => 'batas waktu pembayaran QRIS',
            'nama_perpustakaan' => 'nama perpustakaan',
            'nama_kepala_pustakawan' => 'nama kepala pustakawan',
            'lama_pinjam_default' => 'lama pinjam default',
            'maks_eksemplar_per_anggota' => 'maksimal eksemplar per anggota',
            'maks_perpanjangan_perpustakaan' => 'batas maksimal perpanjangan',
            'denda_maksimal_perpustakaan' => 'denda maksimal perpustakaan',
            'blokir_denda_melebihi' => 'batas blokir denda belum lunas',
            'blokir_terlambat_hari' => 'batas blokir keterlambatan (hari)',
        ];
    }
}
