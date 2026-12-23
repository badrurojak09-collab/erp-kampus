<?php

namespace App\Services;

use App\Models\AkreditasiInstitusi;
use App\Models\CmsArtikel;
use App\Models\CmsFasilitas;
use App\Models\CmsPengaturan;
use App\Models\CmsProdiTampil;
use App\Models\CmsStatistik;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\GelombangPmb;
use App\Models\Mahasiswa;
use App\Models\PengaturanSistem;
use App\Models\Pengumuman;
use App\Models\Prodi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class LandingPageService
{
    /**
     * Kumpulkan seluruh data untuk halaman depan publik dengan cadangan aman
     * bila tabel CMS belum dimigrasi atau sebagian data opsional masih kosong.
     *
     * @return array<string, mixed>
     */
    public function dataBeranda(): array
    {
        $sistem = PengaturanSistem::aktif();
        $cms = CmsPengaturan::aktif();
        $adaFakultas = Fakultas::ada();

        $ringkasanDb = $this->ringkasanDb();
        $statistik = $this->ambilStatistik($cms, $ringkasanDb, $adaFakultas);
        $prodi = $this->ambilProdi($cms, $adaFakultas);
        $fakultas = $adaFakultas
            ? Fakultas::query()->withCount('prodi')->orderBy('nama')->get()
            : collect();
        $fasilitas = $this->ambilFasilitas($cms);
        $berita = $this->ambilArtikel($cms, 'berita', 4);
        $agenda = $this->ambilArtikel($cms, 'agenda', 4);
        $pengumuman = $cms->tampil_pengumuman
            ? Pengumuman::publik()
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();
        $gelombangAktif = GelombangPmb::query()
            ->buka()
            ->orderBy('tanggal_tutup')
            ->first();
        $akreditasiInstitusi = $this->ambilAkreditasiInstitusi();

        return [
            'sistem' => $sistem,
            'cms' => $cms,
            'adaFakultas' => $adaFakultas,
            'fakultas' => $fakultas,
            'ringkasanDb' => $ringkasanDb,
            'statistik' => $statistik,
            'prodi' => $prodi,
            'fasilitas' => $fasilitas,
            'berita' => $berita,
            'agenda' => $agenda,
            'pengumuman' => $pengumuman,
            'gelombangAktif' => $gelombangAktif,
            'akreditasiInstitusi' => $akreditasiInstitusi,
            'heroKicker' => $this->heroKicker($cms, $sistem, $gelombangAktif),
            'heroJudul' => trim((string) $cms->hero_judul) !== '' ? trim((string) $cms->hero_judul) : $sistem->nama_institusi,
            'heroSubjudul' => trim((string) $cms->hero_subjudul) !== '' ? trim((string) $cms->hero_subjudul) : $sistem->tagline_tampil,
            'heroGambarUrl' => $cms->hero_gambar_url ?: $sistem->foto_url,
            'ctaPrimerLabel' => trim((string) $cms->hero_cta_primer_label) !== '' ? trim((string) $cms->hero_cta_primer_label) : 'Daftar PMB',
            'ctaPrimerUrl' => trim((string) $cms->hero_cta_primer_url) !== '' ? trim((string) $cms->hero_cta_primer_url) : route('pmb.publik.create'),
            'ctaSekunderLabel' => trim((string) $cms->hero_cta_sekunder_label) !== '' ? trim((string) $cms->hero_cta_sekunder_label) : 'Masuk',
            'ctaSekunderUrl' => trim((string) $cms->hero_cta_sekunder_url) !== '' ? trim((string) $cms->hero_cta_sekunder_url) : route('login'),
            'sambutanIsi' => trim((string) $cms->sambutan_isi) !== '' ? trim((string) $cms->sambutan_isi) : $sistem->sambutan_tampil,
            'misiList' => $this->pecahBaris((string) $sistem->misi_tampil),
        ];
    }

    /**
     * @return array<string, int|string|null>
     */
    public function ringkasanDb(): array
    {
        $akreditasi = $this->ambilAkreditasiInstitusi();

        return [
            'mahasiswa_aktif' => Mahasiswa::query()->where('status', 'aktif')->count(),
            'dosen_aktif' => Dosen::query()->where('status', 'aktif')->count(),
            'prodi_aktif' => Prodi::query()->count(),
            'fakultas_aktif' => Fakultas::query()->count(),
            'akreditasi_institusi' => $akreditasi?->peringkat ?: null,
        ];
    }

    private function ambilAkreditasiInstitusi(): ?AkreditasiInstitusi
    {
        if (! Schema::hasTable('akreditasi_institusi')) {
            return null;
        }

        return AkreditasiInstitusi::query()
            ->whereNotNull('peringkat')
            ->orderByDesc('masa_berlaku_akhir')
            ->orderByDesc('id')
            ->first();
    }

    private function heroKicker(CmsPengaturan $cms, PengaturanSistem $sistem, ?GelombangPmb $gelombangAktif): string
    {
        $kicker = trim((string) $cms->hero_kicker);

        if ($kicker !== '') {
            return $kicker;
        }

        if ($gelombangAktif) {
            return 'Pendaftaran Dibuka · '.$gelombangAktif->nama;
        }

        return $sistem->label_jenis;
    }

    /**
     * @param  array<string, int|string|null>  $ringkasanDb
     * @return array<int, array{label: string, nilai: string, suffix: string, keterangan: ?string}>
     */
    private function ambilStatistik(CmsPengaturan $cms, array $ringkasanDb, bool $adaFakultas): array
    {
        if (! $cms->tampil_statistik) {
            return [];
        }

        if (Schema::hasTable('cms_statistik')) {
            $items = CmsStatistik::query()->aktif()->get();

            if ($items->isNotEmpty()) {
                return $items
                    ->filter(fn (CmsStatistik $item): bool => $adaFakultas || $item->sumber !== 'fakultas_aktif')
                    ->map(fn (CmsStatistik $item): array => [
                        'label' => $item->label,
                        'nilai' => $item->nilaiTampil($ringkasanDb),
                        'suffix' => (string) ($item->suffix ?? ''),
                        'keterangan' => $item->keterangan,
                    ])
                    ->values()
                    ->all();
            }
        }

        // Cadangan otomatis dari data master bila statistik CMS belum diisi.
        $cadangan = [
            [
                'label' => 'Mahasiswa Aktif',
                'nilai' => number_format((int) ($ringkasanDb['mahasiswa_aktif'] ?? 0), 0, ',', '.'),
                'suffix' => '',
                'keterangan' => 'Terdaftar pada semester berjalan',
            ],
            [
                'label' => 'Program Studi',
                'nilai' => number_format((int) ($ringkasanDb['prodi_aktif'] ?? 0), 0, ',', '.'),
                'suffix' => '',
                'keterangan' => 'Pilihan jenjang pendidikan tinggi',
            ],
            [
                'label' => 'Dosen Aktif',
                'nilai' => number_format((int) ($ringkasanDb['dosen_aktif'] ?? 0), 0, ',', '.'),
                'suffix' => '',
                'keterangan' => 'Tenaga pendidik berpengalaman',
            ],
        ];

        if (! empty($ringkasanDb['akreditasi_institusi'])) {
            $cadangan[] = [
                'label' => 'Akreditasi Institusi',
                'nilai' => (string) $ringkasanDb['akreditasi_institusi'],
                'suffix' => '',
                'keterangan' => 'Peringkat mutu institusi aktif',
            ];
        }

        return $cadangan;
    }

    /**
     * Ambil daftar prodi langsung dari tabel master `prodi`, diperkaya konfigurasi
     * tampil/sembunyi dan deskripsi singkat dari `cms_prodi_tampil` tanpa duplikasi.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function ambilProdi(CmsPengaturan $cms, bool $adaFakultas): Collection
    {
        if (! $cms->tampil_prodi) {
            return collect();
        }

        $relasi = ['akreditasiTerbaru'];
        if ($adaFakultas) {
            $relasi[] = 'fakultas';
        }

        $daftarProdi = Prodi::query()->with($relasi)->orderBy('nama')->get();

        $konfigurasi = Schema::hasTable('cms_prodi_tampil')
            ? CmsProdiTampil::query()->get()->keyBy('prodi_id')
            : collect();

        return $daftarProdi
            ->map(function (Prodi $prodi) use ($konfigurasi, $adaFakultas): ?array {
                /** @var CmsProdiTampil|null $meta */
                $meta = $konfigurasi->get($prodi->id);

                if ($meta !== null && ! $meta->is_tampil) {
                    return null;
                }

                return [
                    'model' => $prodi,
                    'id' => $prodi->id,
                    'kode' => $prodi->kode_prodi,
                    'nama' => $prodi->nama,
                    'jenjang' => $prodi->jenjang,
                    'fakultas_nama' => $adaFakultas && $prodi->fakultas ? $prodi->fakultas->nama : null,
                    'fakultas_id' => $adaFakultas && $prodi->fakultas ? $prodi->fakultas->id : null,
                    'akreditasi' => $prodi->akreditasiTerbaru?->peringkat,
                    'lembaga_akreditasi' => $prodi->akreditasiTerbaru?->lembaga,
                    'ketua_prodi' => $prodi->ketua_prodi_lengkap ?: null,
                    'is_unggulan' => (bool) ($meta?->is_unggulan ?? false),
                    'deskripsi' => trim((string) ($meta?->deskripsi_singkat ?? '')) ?: null,
                    'gambar_url' => $meta?->gambar_url,
                    'urutan' => (int) ($meta?->urutan ?? 9999),
                ];
            })
            ->filter()
            ->sortBy([
                ['is_unggulan', 'desc'],
                ['urutan', 'asc'],
                ['nama', 'asc'],
            ])
            ->values();
    }

    /**
     * @return Collection<int, CmsFasilitas>
     */
    private function ambilFasilitas(CmsPengaturan $cms): Collection
    {
        if (! $cms->tampil_fasilitas || ! Schema::hasTable('cms_fasilitas')) {
            return collect();
        }

        return CmsFasilitas::query()->aktif()->limit(12)->get();
    }

    /**
     * @return Collection<int, CmsArtikel>
     */
    private function ambilArtikel(CmsPengaturan $cms, string $tipe, int $limit): Collection
    {
        if (! $cms->tampil_berita || ! Schema::hasTable('cms_artikel')) {
            return collect();
        }

        $query = CmsArtikel::query()->terbit()->where('tipe', $tipe);

        if ($tipe === 'agenda') {
            $query->orderByRaw('CASE WHEN tanggal_acara IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('tanggal_acara')
                ->orderByDesc('tanggal_publikasi');
        } else {
            $query->orderByDesc('is_unggulan')
                ->orderByDesc('tanggal_publikasi')
                ->orderByDesc('id');
        }

        return $query->limit($limit)->get();
    }

    /**
     * @return array<int, string>
     */
    private function pecahBaris(string $teks): array
    {
        $baris = preg_split('/\r\n|\r|\n/', $teks) ?: [];

        return array_values(array_filter(
            array_map('trim', $baris),
            fn (string $item): bool => $item !== '',
        ));
    }
}
