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
    ];

    protected function casts(): array
    {
        return [
            'denda_perpustakaan' => 'decimal:2',
            'pertemuan_per_semester' => 'integer',
            'cuti_melahirkan_maks_hari' => 'integer',
            'sosial_media' => 'array',
            'keunggulan' => 'array',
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
            ],
        );
    }

    public function getLabelJenisAttribute(): string
    {
        return config('sistem.jenis.'.$this->jenis_perguruan_tinggi, $this->jenis_perguruan_tinggi);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('uploads/'.$this->logo) : null;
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
