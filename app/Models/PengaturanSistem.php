<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanSistem extends Model
{
    public const SOSIAL_MEDIA = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'x' => 'X (Twitter)',
        'youtube' => 'YouTube',
        'tiktok' => 'TikTok',
    ];

    public const BKD_DEFAULT = [
        'sks_pembimbing1' => 0.50,
        'sks_pembimbing2' => 0.25,
        'sks_penguji' => 0.25,
        'sks_tugas' => 3.00,
    ];

    public const BKD_KOLOM = [
        'sks_pembimbing1' => 'bkd_sks_pembimbing1',
        'sks_pembimbing2' => 'bkd_sks_pembimbing2',
        'sks_penguji' => 'bkd_sks_penguji',
        'sks_tugas' => 'bkd_sks_tugas',
    ];

    /**
     * Penimpaan templat dokumen sementara (misal untuk audit PDF) tanpa mengubah baris aktif.
     *
     * @var array{templat_surat?:string, templat_keuangan?:string}|null
     */
    public static ?array $templateOverride = null;

    public static function setTemplateOverride(?array $override): void
    {
        self::$templateOverride = $override;
    }

    protected $table = 'pengaturan_sistem';

    protected $fillable = [
        'nama_institusi',
        'jenis_perguruan_tinggi',
        'alamat',
        'telepon',
        'email',
        'logo',
        'format_nim',
        'pertemuan_per_semester',
        'cuti_melahirkan_maks_hari',
        'kehadiran_minimal',
        'ambang_peringatan_absen',
        'tahun_akademik_id',
        'denda_perpustakaan',
        'bkd_sks_pembimbing1',
        'bkd_sks_pembimbing2',
        'bkd_sks_penguji',
        'bkd_sks_tugas',
        'tagline',
        'sambutan',
        'visi',
        'misi',
        'sejarah',
        'sosial_media',
        'keunggulan',
        'foto',
        'google_drive_kredensial',
        'google_drive_shared_drive_id',
        'unggahan_drive',
        'tema_aksen',
        'feeder_url',
        'feeder_kode_pt',
        'feeder_username',
        'feeder_password',
        'feeder_aktif',
        'mode_blok',
        'templat_surat',
        'templat_keuangan',
        'dokumen_tampilkan_logo',
        'dokumen_warna_aksen',
        'dokumen_footer',
        'qris_gambar',
        'qris_nama_merchant',
        'qris_nmid',
        'qris_catatan',
        'qris_aktif',
        'qris_batas_jam',
        'nama_perpustakaan',
        'nama_kepala_pustakawan',
        'lama_pinjam_default',
        'maks_eksemplar_per_anggota',
        'maks_perpanjangan_perpustakaan',
        'denda_maksimal_perpustakaan',
        'blokir_denda_melebihi',
        'blokir_terlambat_hari',
        'ambang_kemiripan_tugas',
        'tampilkan_kemiripan_mahasiswa',
        'repositori_ukuran_maks_mb',
        'repositori_publik_beranda',
        'obe_ambang_ketercapaian',
        'obe_tampilkan_capaian_mahasiswa',
        'obe_nilai_a_min',
        'obe_nilai_b_min',
        'obe_nilai_c_min',
        'obe_nilai_d_min',
        'tema_dasbor',
    ];

    protected function casts(): array
    {
        return [
            'denda_perpustakaan' => 'decimal:2',
            'bkd_sks_pembimbing1' => 'decimal:2',
            'bkd_sks_pembimbing2' => 'decimal:2',
            'bkd_sks_penguji' => 'decimal:2',
            'bkd_sks_tugas' => 'decimal:2',
            'pertemuan_per_semester' => 'integer',
            'cuti_melahirkan_maks_hari' => 'integer',
            'kehadiran_minimal' => 'float',
            'ambang_peringatan_absen' => 'integer',
            'sosial_media' => 'array',
            'keunggulan' => 'array',
            'google_drive_kredensial' => 'encrypted',
            'unggahan_drive' => 'boolean',
            'feeder_password' => 'encrypted',
            'feeder_aktif' => 'boolean',
            'dokumen_tampilkan_logo' => 'boolean',
            'qris_aktif' => 'boolean',
            'qris_batas_jam' => 'integer',
            'lama_pinjam_default' => 'integer',
            'maks_eksemplar_per_anggota' => 'integer',
            'maks_perpanjangan_perpustakaan' => 'integer',
            'denda_maksimal_perpustakaan' => 'decimal:2',
            'blokir_denda_melebihi' => 'decimal:2',
            'blokir_terlambat_hari' => 'integer',
            'ambang_kemiripan_tugas' => 'integer',
            'tampilkan_kemiripan_mahasiswa' => 'boolean',
            'repositori_ukuran_maks_mb' => 'integer',
            'repositori_publik_beranda' => 'boolean',
            'obe_ambang_ketercapaian' => 'integer',
            'obe_tampilkan_capaian_mahasiswa' => 'boolean',
            'obe_nilai_a_min' => 'integer',
            'obe_nilai_b_min' => 'integer',
            'obe_nilai_c_min' => 'integer',
            'obe_nilai_d_min' => 'integer',
        ];
    }

    public static function aktif(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'nama_institusi' => config('sistem.nama_institusi', 'ERP Kampus'),
                'jenis_perguruan_tinggi' => config('sistem.jenis_perguruan_tinggi', 'universitas'),
                'alamat' => config('sistem.alamat'),
                'telepon' => config('sistem.telepon'),
                'email' => config('sistem.email'),
                'format_nim' => config('sistem.format_nim', '{tahun}{kode_prodi}{urut}'),
                'pertemuan_per_semester' => config('sdm.pertemuan_per_semester', 16),
                'cuti_melahirkan_maks_hari' => 180,
                'ambang_peringatan_absen' => 10,
                'denda_perpustakaan' => config('sistem.denda_perpustakaan', 1000),
                'tema_aksen' => config('tema.default', 'hijau_hutan'),
            ],
        );
    }

    /**
     * Persentase kehadiran minimal untuk syarat ujian. Default 75%.
     */
    /**
     * Pilihan templat surat dan keuangan untuk Pengaturan Sistem.
     *
     * @return array<string, array<string, string>>
     */
    public static function pilihanTemplatSurat(): array
    {
        return (array) config('dokumen.templat_surat', []);
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function pilihanTemplatKeuangan(): array
    {
        return (array) config('dokumen.templat_keuangan', []);
    }

    /**
     * @return array<string, array<string, string|null>>
     */
    public static function pilihanAksenDokumen(): array
    {
        return (array) config('dokumen.aksen', []);
    }

    /**
     * Nilai kolom dokumen dengan cadangan aman bila kolom belum ada di database lama.
     */
    public function nilaiDokumen(string $kolom, mixed $bawaan = null): mixed
    {
        static $kolomAda = [];
        $kunci = $kolom;

        if (! array_key_exists($kunci, $kolomAda)) {
            $kolomAda[$kunci] = static::query()->getConnection()->getSchemaBuilder()->hasColumn($this->getTable(), $kolom);
        }

        if (! $kolomAda[$kunci]) {
            return $bawaan;
        }

        $nilai = $this->getAttribute($kolom);

        return $nilai === null || $nilai === '' ? $bawaan : $nilai;
    }

    /**
     * Konfigurasi dokumen aktif untuk view cetak, PDF, dan pratinjau.
     *
     * @return array<string, mixed>
     */
    public function dokumenConfig(): array
    {
        $templatSurat = (string) $this->nilaiDokumen('templat_surat', 'klasik_resmi');
        if (! isset(self::pilihanTemplatSurat()[$templatSurat])) {
            $templatSurat = 'klasik_resmi';
        }

        $templatKeuangan = (string) $this->nilaiDokumen('templat_keuangan', 'klasik_kotak');
        if (! isset(self::pilihanTemplatKeuangan()[$templatKeuangan])) {
            $templatKeuangan = 'klasik_kotak';
        }

        if (is_array(self::$templateOverride)) {
            if (isset(self::$templateOverride['templat_surat']) && isset(self::pilihanTemplatSurat()[self::$templateOverride['templat_surat']])) {
                $templatSurat = (string) self::$templateOverride['templat_surat'];
            }
            if (isset(self::$templateOverride['templat_keuangan']) && isset(self::pilihanTemplatKeuangan()[self::$templateOverride['templat_keuangan']])) {
                $templatKeuangan = (string) self::$templateOverride['templat_keuangan'];
            }
        }

        $aksen = (string) $this->nilaiDokumen('dokumen_warna_aksen', (string) config('dokumen.default_aksen', 'hijau_hutan'));
        $palet = self::paletAksen($aksen);

        return [
            'templat_surat' => $templatSurat,
            'label_templat_surat' => self::pilihanTemplatSurat()[$templatSurat]['label'] ?? $templatSurat,
            'templat_keuangan' => $templatKeuangan,
            'label_templat_keuangan' => self::pilihanTemplatKeuangan()[$templatKeuangan]['label'] ?? $templatKeuangan,
            'tampilkan_logo' => (bool) $this->nilaiDokumen('dokumen_tampilkan_logo', true),
            'aksen' => $aksen,
            'aksen_label' => $palet['label'],
            'primer' => $palet['primer'],
            'gelap' => $palet['gelap'],
            'lembut' => $palet['lembut'],
            'garis' => $palet['garis'],
            'emas' => $palet['emas'],
            'footer' => trim((string) $this->nilaiDokumen('dokumen_footer', '')) ?: (string) config('dokumen.footer_bawaan', ''),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function paletAksen(string $kunci): array
    {
        $pilihan = self::pilihanAksenDokumen();
        $tema = self::temaAktif();
        $dasar = [
            'primer' => (string) ($tema['primer_600'] ?? '#234B39'),
            'gelap' => (string) ($tema['primer_800'] ?? '#153024'),
            'lembut' => (string) ($tema['primer_50'] ?? '#F0F5F0'),
            'garis' => (string) ($tema['primer_200'] ?? '#C5D9CA'),
            'emas' => '#B8874B',
        ];

        if ($kunci === 'tema' || ! isset($pilihan[$kunci])) {
            if ($kunci !== 'tema' && isset($pilihan[$kunci])) {
                $data = $pilihan[$kunci];
                $dasar = array_merge($dasar, array_filter([
                    'primer' => $data['primer'] ?? null,
                    'gelap' => $data['gelap'] ?? null,
                    'lembut' => $data['lembut'] ?? null,
                    'garis' => $data['garis'] ?? null,
                    'emas' => $data['emas'] ?? null,
                ]));

                return array_merge(['label' => $data['label'] ?? $kunci], $dasar);
            }

            $label = $pilihan['tema']['label'] ?? 'Ikuti Tema Aplikasi';

            return array_merge(['label' => $label], $dasar);
        }

        $data = $pilihan[$kunci];
        $dasar = array_merge($dasar, array_filter([
            'primer' => $data['primer'] ?? null,
            'gelap' => $data['gelap'] ?? null,
            'lembut' => $data['lembut'] ?? null,
            'garis' => $data['garis'] ?? null,
            'emas' => $data['emas'] ?? null,
        ]));

        return array_merge(['label' => $data['label'] ?? $kunci], $dasar);
    }

    /**
     * Konfigurasi QRIS statis dengan nilai bawaan aman bila kolom belum ada.
     *
     * @return array<string, mixed>
     */
    public function qrisConfig(): array
    {
        $gambar = $this->nilaiDokumen('qris_gambar', null);
        $path = $gambar ? uploads_path($gambar) : null;
        $gambarAda = $path !== null && is_file($path);

        return [
            'gambar' => $gambar,
            'gambar_url' => $gambarAda ? asset('uploads/'.$gambar) : null,
            'gambar_ada' => $gambarAda,
            'nama_merchant' => (string) $this->nilaiDokumen('qris_nama_merchant', ''),
            'nmid' => (string) $this->nilaiDokumen('qris_nmid', ''),
            'catatan' => (string) $this->nilaiDokumen('qris_catatan', 'Cantumkan NIM dan nominal unik pada berita pembayaran.'),
            'aktif' => (bool) $this->nilaiDokumen('qris_aktif', false),
            'batas_jam' => max(1, (int) $this->nilaiDokumen('qris_batas_jam', 24)),
        ];
    }

    /**
     * Bobot SKS BKD dengan nilai bawaan PO BKD (Kepdirjendikti 12/E/KPT/2021).
     *
     * @return array{sks_pembimbing1:float, sks_pembimbing2:float, sks_penguji:float, sks_tugas:float}
     */
    public function bkdConfig(): array
    {
        $hasil = [];

        foreach (self::BKD_KOLOM as $kunci => $kolom) {
            $nilai = $this->nilaiDokumen($kolom, self::BKD_DEFAULT[$kunci]);
            $hasil[$kunci] = round((float) $nilai, 2);
        }

        return $hasil;
    }

    /**
     * Konfigurasi identitas dan sirkulasi perpustakaan, dengan cadangan aman bila kolom belum ada.
     *
     * @return array<string, mixed>
     */
    public function perpustakaanConfig(): array
    {
        $namaDefault = 'Perpustakaan '.$this->nama_institusi;
        $skema = static::query()->getConnection()->getSchemaBuilder();
        $tabel = $this->getTable();
        $ambil = function (string $kolom, mixed $bawaan) use ($skema, $tabel): mixed {
            if (! $skema->hasColumn($tabel, $kolom)) {
                return $bawaan;
            }
            $nilai = $this->getAttribute($kolom);

            return $nilai === null || $nilai === '' ? $bawaan : $nilai;
        };

        return [
            'nama_perpustakaan' => trim((string) $ambil('nama_perpustakaan', '')) ?: $namaDefault,
            'nama_kepala_pustakawan' => trim((string) $ambil('nama_kepala_pustakawan', '')) ?: 'Kepala Perpustakaan',
            'denda_per_hari' => (float) $ambil('denda_perpustakaan', config('perpustakaan.denda_per_hari', 1000)),
            'lama_pinjam_default' => (int) $ambil('lama_pinjam_default', config('perpustakaan.lama_pinjam_hari', 7)),
            'maks_eksemplar_per_anggota' => (int) $ambil('maks_eksemplar_per_anggota', config('perpustakaan.maks_pinjam', 3)),
            'maks_perpanjangan_perpustakaan' => (int) $ambil('maks_perpanjangan_perpustakaan', config('perpustakaan.maks_perpanjangan', 2)),
            'denda_maksimal_perpustakaan' => (float) $ambil('denda_maksimal_perpustakaan', config('perpustakaan.denda_maksimal', 50000)),
            'blokir_denda_melebihi' => (float) $ambil('blokir_denda_melebihi', config('perpustakaan.blokir_denda_melebihi', 50000)),
            'blokir_terlambat_hari' => (int) $ambil('blokir_terlambat_hari', config('perpustakaan.blokir_terlambat_hari', 14)),
        ];
    }

    public static function kehadiranMinimal(): float
    {
        $nilai = static::aktif()->kehadiran_minimal;

        return $nilai !== null && $nilai !== '' ? (float) $nilai : 75.0;
    }

    /**
     * Ambang peringatan presensi mahasiswa per mata kuliah (poin di bawah batas minimal).
     */
    public static function ambangPeringatanAbsen(): float
    {
        $nilai = static::aktif()->ambang_peringatan_absen;

        return $nilai !== null && $nilai !== '' ? (float) $nilai : 10.0;
    }

    public static function ambangPeringatan(): float
    {
        return static::ambangPeringatanAbsen();
    }

    public static function ambangKemiripanTugas(): int
    {
        return (int) (static::aktif()->ambang_kemiripan_tugas ?? 25);
    }

    public static function tampilkanKemiripanMahasiswa(): bool
    {
        return (bool) (static::aktif()->tampilkan_kemiripan_mahasiswa ?? false);
    }

    public static function repositoriUkuranMaksMb(): int
    {
        $nilai = (int) (static::aktif()->repositori_ukuran_maks_mb ?? 30);

        return min(100, max(1, $nilai));
    }

    public static function repositoriPublikBeranda(): bool
    {
        return (bool) (static::aktif()->repositori_publik_beranda ?? false);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function pilihanTema(): array
    {
        return (array) config('tema.pilihan', []);
    }

    public static function pilihanTemaDasbor(): array
    {
        return [
            'standar' => [
                'label' => 'Standar',
                'deskripsi' => 'Tampilan dashboard seperti biasa, tanpa blur atau animasi latar.',
            ],
            'kaca_halus' => [
                'label' => 'Kaca Halus',
                'deskripsi' => 'Panel kaca transparan dengan blur moderat dan blob latar lembut.',
            ],
            'kaca_penuh' => [
                'label' => 'Kaca Penuh',
                'deskripsi' => 'Blur lebih kuat dan blob latar lebih nyata.',
            ],
        ];
    }

    public static function temaDasborAktif(?self $pengaturan = null): string
    {
        $pengaturan ??= static::aktif();
        $pilihan = self::pilihanTemaDasbor();
        $nilai = (string) ($pengaturan->tema_dasbor ?? 'standar');

        return isset($pilihan[$nilai]) ? $nilai : 'standar';
    }

    public static function temaDefault(): string
    {
        $default = (string) config('tema.default', 'hijau_hutan');
        $pilihan = self::pilihanTema();

        return isset($pilihan[$default]) ? $default : (string) (array_key_first($pilihan) ?? $default);
    }

    /**
     * @return array<string, mixed>
     */
    public static function temaAktif(?self $pengaturan = null): array
    {
        $pengaturan ??= static::aktif();
        $pilihan = self::pilihanTema();
        $default = self::temaDefault();
        $kunci = (string) ($pengaturan->tema_aksen ?: $default);

        if (! isset($pilihan[$kunci])) {
            $kunci = $default;
        }

        return array_merge(['kunci' => $kunci], $pilihan[$kunci] ?? []);
    }

    public function getLabelJenisAttribute(): string
    {
        return config('sistem.jenis.'.$this->jenis_perguruan_tinggi, $this->jenis_perguruan_tinggi);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        $path = 'uploads/'.$this->logo;
        $fullPath = uploads_path($this->logo);

        // Return asset URL only if file exists; otherwise return null for placeholder
        if (is_file($fullPath) && is_readable($fullPath)) {
            return asset($path);
        }

        // Return null so the view can show a placeholder instead of a broken image
        return null;
    }

    public function getLogoDataUriAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        $path = uploads_path($this->logo);

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $isi = @file_get_contents($path);

        if ($isi === false) {
            return null;
        }

        // mime_content_type butuh ekstensi fileinfo; sediakan cadangan bila tidak aktif.
        $mime = null;

        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($path) ?: null;
        }

        if ($mime === null) {
            $info = @getimagesize($path);
            $mime = is_array($info) && ! empty($info['mime']) ? $info['mime'] : 'image/png';
        }

        return 'data:'.$mime.';base64,'.base64_encode($isi);
    }

    public function googleDriveTerisi(): bool
    {
        return ! empty($this->google_drive_kredensial);
    }

    public function googleDriveEmail(): ?string
    {
        if (empty($this->google_drive_kredensial)) {
            return null;
        }

        $data = json_decode((string) $this->google_drive_kredensial, true);

        return is_array($data) && ! empty($data['client_email']) ? (string) $data['client_email'] : null;
    }

    public function googleDriveSharedDriveId(): string
    {
        return trim((string) ($this->google_drive_shared_drive_id ?: config('google_drive.shared_drive_id')));
    }

    public function feederTerisi(): bool
    {
        return trim((string) $this->feeder_username) !== ''
            && trim((string) $this->feeder_password) !== '';
    }

    public function feederPasswordTerisi(): bool
    {
        return trim((string) $this->feeder_password) !== '';
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset('uploads/'.$this->foto) : null;
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim((string) $this->nama_institusi)) ?: [];
        $huruf = '';

        foreach ($kata as $item) {
            if ($item !== '' && ! in_array(strtolower($item), ['dan', '&', '-'], true)) {
                $huruf .= mb_substr($item, 0, 1);
            }
            if (mb_strlen($huruf) >= 2) {
                break;
            }
        }

        return mb_strtoupper($huruf !== '' ? $huruf : 'EK');
    }

    public function getKontakAttribute(): string
    {
        return collect([
            $this->alamat,
            $this->telepon ? 'Telp. '.$this->telepon : null,
            $this->email,
        ])->filter()->implode(' · ');
    }

    public function getTaglineTampilAttribute(): string
    {
        return $this->tagline ?: (string) config('sistem.konten.tagline', 'Membangun generasi unggul dan berdaya saing');
    }

    public function getSambutanTampilAttribute(): string
    {
        $sambutan = $this->sambutan ?: (string) config('sistem.konten.sambutan', 'Selamat datang di :nama.');

        return str_replace(':nama', $this->nama_institusi, $sambutan);
    }

    public function getVisiTampilAttribute(): string
    {
        return $this->visi ?: (string) config('sistem.konten.visi', '');
    }

    public function getMisiTampilAttribute(): string
    {
        return $this->misi ?: (string) config('sistem.konten.misi', '');
    }

    public function getSejarahTampilAttribute(): string
    {
        $sejarah = $this->sejarah ?: (string) config('sistem.konten.sejarah', ':nama adalah perguruan tinggi yang melayani pendidikan masyarakat.');

        return str_replace(':nama', $this->nama_institusi, $sejarah);
    }

    /**
     * @return array<int, string>
     */
    public function getKeunggulanTampilAttribute(): array
    {
        $keunggulan = array_values(array_filter(
            (array) ($this->keunggulan ?? []),
            fn ($item) => trim((string) $item) !== '',
        ));

        if ($keunggulan !== []) {
            return $keunggulan;
        }

        return array_values(array_filter((array) config('sistem.konten.keunggulan', [])));
    }

    /**
     * @return array<string, string>
     */
    public function getSosialMediaTampilAttribute(): array
    {
        $hasil = [];
        $data = (array) ($this->sosial_media ?? []);

        foreach (self::SOSIAL_MEDIA as $kunci => $label) {
            $url = trim((string) ($data[$kunci] ?? ''));
            if ($url !== '') {
                $hasil[$label] = $url;
            }
        }

        return $hasil;
    }
}
