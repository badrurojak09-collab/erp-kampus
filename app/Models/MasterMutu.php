<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MasterMutu extends Model
{
    public const JENIS = [
        'kelompok_standar' => 'Kelompok Standar Mutu',
        'peringkat_akreditasi' => 'Peringkat Akreditasi',
        'lembaga_akreditasi' => 'Lembaga Akreditasi',
        'jenis_dokumen' => 'Jenis Dokumen Mutu',
        'status_dokumen' => 'Status Dokumen Mutu',
        'kategori_temuan' => 'Kategori Temuan',
        'status_temuan' => 'Status Temuan',
        'jawaban_ami' => 'Pilihan Jawaban Checklist AMI',
        'jenis_borang' => 'Jenis Borang/LED Akreditasi',
        'status_akreditasi' => 'Status Data Akreditasi',
        'peringatan_akreditasi' => 'Status/Peringatan Akreditasi',
        'status_siklus' => 'Status Siklus PPEPP',
        'status_pengendalian' => 'Status Pengendalian PPEPP',
        'status_ami' => 'Status Periode AMI',
        'status_tugas' => 'Status Tugas Audit',
        'status_rtm' => 'Status Tindak Lanjut RTM',
    ];

    protected $table = 'spmi_master_acuan';

    protected $fillable = [
        'jenis',
        'kode',
        'nama',
        'nilai',
        'urutan',
        'is_aktif',
        'catatan',
        'dasar_hukum',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'urutan' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function scopeJenis(Builder $query, string $jenis): Builder
    {
        return $query->where('jenis', $jenis);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('id');
    }

    /**
     * Opsi aktif untuk form: kode => nama.
     *
     * @param  array<string, string>  $fallback
     * @return array<string, string>
     */
    public static function opsi(string $jenis, array $fallback = []): array
    {
        $baris = static::query()->jenis($jenis)->aktif()->urut()->get(['kode', 'nama']);

        if ($baris->isEmpty()) {
            return $fallback;
        }

        return $baris->pluck('nama', 'kode')->all();
    }

    /**
     * Semua opsi (termasuk nonaktif) untuk label data lama.
     *
     * @param  array<string, string>  $fallback
     * @return array<string, string>
     */
    public static function semuaOpsi(string $jenis, array $fallback = []): array
    {
        $baris = static::query()->jenis($jenis)->urut()->get(['kode', 'nama']);

        if ($baris->isEmpty()) {
            return $fallback;
        }

        return $baris->pluck('nama', 'kode')->all();
    }

    /**
     * @param  array<string, string>  $fallback
     */
    public static function label(string $jenis, ?string $kode, array $fallback = []): string
    {
        if ($kode === null || $kode === '') {
            return '-';
        }

        $nama = static::query()->jenis($jenis)->where('kode', $kode)->value('nama');

        if (is_string($nama) && $nama !== '') {
            return $nama;
        }

        return $fallback[$kode] ?? $kode;
    }

    /**
     * @param  array<string, string>  $fallback
     * @return array<int, string>
     */
    public static function kode(string $jenis, array $fallback = []): array
    {
        return array_keys(static::opsi($jenis, $fallback));
    }

    public static function nilai(string $jenis, ?string $kode): ?float
    {
        if ($kode === null || $kode === '') {
            return null;
        }

        $baris = static::query()->jenis($jenis)->where('kode', $kode)->first(['nilai']);

        if (! $baris || $baris->nilai === null) {
            return null;
        }

        return (float) $baris->nilai;
    }

    public static function jenisLabel(string $jenis): string
    {
        return self::JENIS[$jenis] ?? $jenis;
    }

    /**
     * Data awal master acuan. Dipakai migration (backfill) dan seeder.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function dataAwal(): array
    {
        $baris = [];
        $tambah = function (string $jenis, string $kode, string $nama, ?float $nilai = null, int $urutan = 0, ?string $catatan = null, ?string $dasarHukum = null) use (&$baris): void {
            $baris[] = [
                'jenis' => $jenis,
                'kode' => $kode,
                'nama' => $nama,
                'nilai' => $nilai,
                'urutan' => $urutan,
                'catatan' => $catatan,
                'dasar_hukum' => $dasarHukum,
            ];
        };

        $snp = [
            'Standar Kompetensi Lulusan',
            'Standar Isi Pembelajaran',
            'Standar Proses Pembelajaran',
            'Standar Penilaian Pendidikan',
            'Standar Dosen dan Tenaga Kependidikan',
            'Standar Penelitian',
            'Standar Pengabdian kepada Masyarakat',
            'Standar Tata Kelola dan Pembiayaan',
        ];

        foreach ($snp as $i => $nama) {
            $tambah('kelompok_standar', 'snp-'.($i + 1), $nama, null, $i + 1, '8 SNP Dikti', 'Permendiktisaintek 39/2025');
        }

        $kategoriLama = [
            'kemahasiswaan' => 'Kemahasiswaan',
            'dosen_tendik' => 'Dosen & Tenaga Kependidikan',
            'pembelajaran' => 'Pembelajaran',
            'penelitian' => 'Penelitian',
            'pengabdian' => 'Pengabdian kepada Masyarakat',
            'tata_kelola' => 'Tata Kelola',
            'pengelolaan' => 'Pengelolaan',
            'pembiayaan' => 'Pembiayaan',
            'lainnya' => 'Lainnya',
        ];

        $u = 20;
        foreach ($kategoriLama as $kode => $nama) {
            $tambah('kelompok_standar', $kode, $nama, null, $u++, 'Kategori lama', 'Pedoman SPMI 2026');
        }

        $peringkat = ['Unggul', 'Baik Sekali', 'Baik', 'Terakreditasi', 'A', 'B', 'C', 'Belum Terakreditasi'];
        foreach ($peringkat as $i => $nama) {
            $tambah('peringkat_akreditasi', $nama, $nama, null, $i + 1, null, 'PerBAN-PT 20/2025');
        }

        $lembaga = ['BAN-PT', 'LAM-INFOKOM', 'LAMEMBA', 'LAMDIK', 'LAM-PTKes', 'LAM-EMBA', 'LAM-SAMA', 'LAM-PT', 'LAM-KES'];
        foreach ($lembaga as $i => $nama) {
            $tambah('lembaga_akreditasi', $nama, $nama, null, $i + 1, null, 'PerBAN-PT 20/2025');
        }

        $jenisDokumen = [
            'kebijakan' => 'Kebijakan',
            'manual' => 'Manual',
            'standar' => 'Standar',
            'formulir' => 'Formulir',
            'sop' => 'SOP',
            'renstra' => 'Renstra',
            'laporan' => 'Laporan',
            'lainnya' => 'Lainnya',
        ];
        $i = 1;
        foreach ($jenisDokumen as $kode => $nama) {
            $tambah('jenis_dokumen', $kode, $nama, null, $i++, null, 'Pedoman SPMI 2026');
        }

        $statusDokumen = ['draf' => 'Draf', 'berlaku' => 'Berlaku', 'revisi' => 'Revisi', 'kadaluarsa' => 'Kadaluarsa', 'arsip' => 'Arsip'];
        $i = 1;
        foreach ($statusDokumen as $kode => $nama) {
            $tambah('status_dokumen', $kode, $nama, null, $i++);
        }

        $kategoriTemuan = ['mayor' => 'Mayor', 'minor' => 'Minor', 'observasi' => 'Observasi'];
        $i = 1;
        foreach ($kategoriTemuan as $kode => $nama) {
            $tambah('kategori_temuan', $kode, $nama, null, $i++, null, 'Pedoman SPMI 2026');
        }

        $statusTemuan = ['terbuka' => 'Terbuka', 'dalam_perbaikan' => 'Dalam Perbaikan', 'selesai' => 'Selesai'];
        $i = 1;
        foreach ($statusTemuan as $kode => $nama) {
            $tambah('status_temuan', $kode, $nama, null, $i++);
        }

        $jawaban = [
            'sesuai' => ['Sesuai', 1.0],
            'sebagian' => ['Sebagian Sesuai', 0.5],
            'tidak_sesuai' => ['Tidak Sesuai', 0.0],
            'tidak_berlaku' => ['Tidak Berlaku', null],
        ];
        $i = 1;
        foreach ($jawaban as $kode => [$nama, $nilai]) {
            $tambah('jawaban_ami', $kode, $nama, $nilai, $i++, 'Nilai kesesuaian checklist AMI', 'Pedoman SPMI 2026');
        }

        $jenisBorang = ['borang' => 'Borang', 'led' => 'LED', 'dokumen' => 'Dokumen Pendukung'];
        $i = 1;
        foreach ($jenisBorang as $kode => $nama) {
            $tambah('jenis_borang', $kode, $nama, null, $i++, null, 'PerBAN-PT 35/2025');
        }

        $statusAkreditasi = ['aktif' => 'Aktif', 'riwayat' => 'Riwayat'];
        $i = 1;
        foreach ($statusAkreditasi as $kode => $nama) {
            $tambah('status_akreditasi', $kode, $nama, null, $i++);
        }

        $peringatan = [
            'aman' => 'Aman',
            'segera' => 'Segera Berakhir',
            'kritis' => 'Kritis (kurang dari 3 bulan)',
            'kedaluwarsa' => 'Kedaluwarsa',
            'belum' => 'Belum Ada Data',
        ];
        $i = 1;
        foreach ($peringatan as $kode => $nama) {
            $tambah('peringatan_akreditasi', $kode, $nama, null, $i++, 'Ambang batas mengikuti konfigurasi pmb.akreditasi_peringatan_bulan');
        }

        $statusSiklus = ['direncanakan' => 'Direncanakan', 'berjalan' => 'Berjalan', 'dievaluasi' => 'Dievaluasi', 'selesai' => 'Selesai'];
        $i = 1;
        foreach ($statusSiklus as $kode => $nama) {
            $tambah('status_siklus', $kode, $nama, null, $i++);
        }

        $statusPengendalian = ['belum' => 'Belum Ditindaklanjuti', 'proses' => 'Dalam Proses', 'selesai' => 'Selesai'];
        $i = 1;
        foreach ($statusPengendalian as $kode => $nama) {
            $tambah('status_pengendalian', $kode, $nama, null, $i++);
        }

        $statusAmi = ['direncanakan' => 'Direncanakan', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'];
        $i = 1;
        foreach ($statusAmi as $kode => $nama) {
            $tambah('status_ami', $kode, $nama, null, $i++);
        }

        $statusTugas = ['dijadwalkan' => 'Dijadwalkan', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai'];
        $i = 1;
        foreach ($statusTugas as $kode => $nama) {
            $tambah('status_tugas', $kode, $nama, null, $i++);
        }

        $statusRtm = ['belum' => 'Belum', 'proses' => 'Proses', 'selesai' => 'Selesai'];
        $i = 1;
        foreach ($statusRtm as $kode => $nama) {
            $tambah('status_rtm', $kode, $nama, null, $i++);
        }

        return $baris;
    }
}
