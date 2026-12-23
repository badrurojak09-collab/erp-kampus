<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class CmsPengaturan extends Model
{
    protected $table = 'cms_pengaturan';

    protected $fillable = [
        'hero_kicker',
        'hero_judul',
        'hero_subjudul',
        'hero_gambar',
        'hero_cta_primer_label',
        'hero_cta_primer_url',
        'hero_cta_sekunder_label',
        'hero_cta_sekunder_url',
        'sambutan_nama',
        'sambutan_jabatan',
        'sambutan_foto',
        'sambutan_kutipan',
        'sambutan_isi',
        'footer_deskripsi',
        'footer_copyright',
        'footer_quick_links',
        'tampil_statistik',
        'tampil_prodi',
        'tampil_sambutan',
        'tampil_fasilitas',
        'tampil_berita',
        'tampil_pengumuman',
        'tampil_cta_pmb',
    ];

    protected function casts(): array
    {
        return [
            'footer_quick_links' => 'array',
            'tampil_statistik' => 'boolean',
            'tampil_prodi' => 'boolean',
            'tampil_sambutan' => 'boolean',
            'tampil_fasilitas' => 'boolean',
            'tampil_berita' => 'boolean',
            'tampil_pengumuman' => 'boolean',
            'tampil_cta_pmb' => 'boolean',
        ];
    }

    public static function tabelTersedia(): bool
    {
        return Schema::hasTable((new static)->getTable());
    }

    public static function aktif(): self
    {
        if (! self::tabelTersedia()) {
            return new static(self::nilaiBawaan());
        }

        return static::query()->firstOrCreate(['id' => 1], self::nilaiBawaan());
    }

    /**
     * @return array<string, mixed>
     */
    public static function nilaiBawaan(): array
    {
        return [
            'hero_cta_primer_label' => 'Daftar PMB',
            'hero_cta_sekunder_label' => 'Masuk',
            'tampil_statistik' => true,
            'tampil_prodi' => true,
            'tampil_sambutan' => true,
            'tampil_fasilitas' => true,
            'tampil_berita' => true,
            'tampil_pengumuman' => true,
            'tampil_cta_pmb' => true,
        ];
    }

    public function getHeroGambarUrlAttribute(): ?string
    {
        return $this->hero_gambar ? asset('uploads/'.$this->hero_gambar) : null;
    }

    public function getSambutanFotoUrlAttribute(): ?string
    {
        return $this->sambutan_foto ? asset('uploads/'.$this->sambutan_foto) : null;
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    public function getQuickLinksTampilAttribute(): array
    {
        $links = [];

        foreach ((array) ($this->footer_quick_links ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));

            if ($label !== '' && $url !== '') {
                $links[] = ['label' => $label, 'url' => $url];
            }
        }

        if ($links !== []) {
            return $links;
        }

        return [
            ['label' => 'Pendaftaran PMB', 'url' => route('pmb.publik.create')],
            ['label' => 'Cek Status PMB', 'url' => route('pmb.publik.status')],
            ['label' => 'Katalog Perpustakaan', 'url' => route('opac.index')],
            ['label' => 'Berita & Agenda', 'url' => route('berita.index')],
            ['label' => 'Portal Akademik', 'url' => route('login')],
        ];
    }

    public function teksFooterCopyright(PengaturanSistem $sistem): string
    {
        $teks = trim((string) $this->footer_copyright);

        if ($teks !== '') {
            return str_replace(
                [':tahun', ':nama'],
                [(string) date('Y'), (string) $sistem->nama_institusi],
                $teks,
            );
        }

        return '© '.date('Y').' '.$sistem->nama_institusi.'. Semua hak dilindungi.';
    }
}
