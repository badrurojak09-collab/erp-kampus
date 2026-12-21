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
        'tahun_akademik_id',
        'denda_perpustakaan',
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
        'tema_aksen',
        'feeder_url',
        'feeder_kode_pt',
        'feeder_username',
        'feeder_password',
        'feeder_aktif',
        'mode_blok',
    ];

    protected function casts(): array
    {
        return [
            'denda_perpustakaan' => 'decimal:2',
            'pertemuan_per_semester' => 'integer',
            'cuti_melahirkan_maks_hari' => 'integer',
            'kehadiran_minimal' => 'float',
            'sosial_media' => 'array',
            'keunggulan' => 'array',
            'google_drive_kredensial' => 'encrypted',
            'feeder_password' => 'encrypted',
            'feeder_aktif' => 'boolean',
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
                'denda_perpustakaan' => config('sistem.denda_perpustakaan', 1000),
                'tema_aksen' => config('tema.default', 'hijau_hutan'),
            ],
        );
    }

    /**
     * Persentase kehadiran minimal untuk syarat ujian. Default 75%.
     */
    public static function kehadiranMinimal(): float
    {
        $nilai = static::aktif()->kehadiran_minimal;

        return $nilai !== null && $nilai !== '' ? (float) $nilai : 75.0;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function pilihanTema(): array
    {
        return (array) config('tema.pilihan', []);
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
        return $this->logo ? asset('uploads/'.$this->logo) : null;
    }

    public function getLogoDataUriAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        $path = public_path('uploads/'.$this->logo);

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
