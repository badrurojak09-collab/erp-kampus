<?php

namespace App\Services;

use App\Models\CekKemiripan;
use App\Models\PengumpulanTugas;
use App\Models\Skripsi;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;
use ZipArchive;

class KemiripanService
{
    private const BATAS_KARAKTER = 200000;

    private const STOPWORDS = [
        'yang', 'dan', 'di', 'ke', 'dari', 'ini', 'itu', 'untuk', 'dengan', 'pada', 'adalah',
        'sebagai', 'dalam', 'oleh', 'atau', 'juga', 'akan', 'telah', 'dapat', 'karena', 'bahwa',
        'tidak', 'ada', 'lebih', 'sudah', 'harus', 'bisa', 'agar', 'saat', 'seperti', 'hingga',
        'namun', 'tetapi', 'maka', 'saja', 'hanya', 'lain', 'setiap', 'para', 'kami', 'kita',
        'saya', 'anda', 'dia', 'mereka', 'nya', 'lah', 'pun', 'antara', 'tentang', 'terhadap',
    ];

    public function cekPengumpulan(PengumpulanTugas $pengumpulan, User $aktor): CekKemiripan
    {
        $pengumpulan->loadMissing('tugas.kelas.mataKuliah.prodi', 'tugas.kelas.tahunAkademik');

        $ekstraksi = $this->ekstrakPengumpulan($pengumpulan);
        $cek = CekKemiripan::create([
            'jenis_dokumen' => 'tugas',
            'dokumen_id' => $pengumpulan->id,
            'isi_teks' => $ekstraksi['teks'],
            'jumlah_kata' => $ekstraksi['jumlah_kata'],
            'status_ekstraksi' => $ekstraksi['status'],
            'pesan_galat' => $ekstraksi['pesan'],
            'dibuat_oleh_id' => $aktor->id,
        ]);

        if ($ekstraksi['status'] !== 'berhasil') {
            app(AuditLogService::class)->catat('cek_kemiripan_tugas', CekKemiripan::class, $cek->id, null, [
                'status' => $cek->status_ekstraksi,
            ]);

            return $cek;
        }

        $kelas = $pengumpulan->tugas->kelas;
        $prodiId = $kelas->mataKuliah?->prodi_id;
        $kandidat = $this->kandidatPengumpulan($pengumpulan, $prodiId);

        $hasil = $this->bandingkan($ekstraksi['teks'], $kandidat);

        $cek->update([
            'persentase' => $hasil['persentase'],
            'jumlah_kata_mirip' => $hasil['jumlah_kata_mirip'],
            'sumber' => $hasil['sumber'],
        ]);

        app(AuditLogService::class)->catat('cek_kemiripan_tugas', CekKemiripan::class, $cek->id, null, [
            'persentase' => $cek->persentase,
            'jumlah_sumber' => count($cek->sumber ?? []),
        ]);

        return $cek->fresh();
    }

    public function cekSkripsi(Skripsi $skripsi, User $aktor): CekKemiripan
    {
        $skripsi->loadMissing('mahasiswa.prodi');

        $ekstraksi = $this->ekstrakSkripsi($skripsi);
        $cek = CekKemiripan::create([
            'jenis_dokumen' => 'skripsi',
            'dokumen_id' => $skripsi->id,
            'isi_teks' => $ekstraksi['teks'],
            'jumlah_kata' => $ekstraksi['jumlah_kata'],
            'status_ekstraksi' => $ekstraksi['status'],
            'pesan_galat' => $ekstraksi['pesan'],
            'dibuat_oleh_id' => $aktor->id,
        ]);

        if ($ekstraksi['status'] !== 'berhasil') {
            app(AuditLogService::class)->catat('cek_kemiripan_skripsi', CekKemiripan::class, $cek->id, null, [
                'status' => $cek->status_ekstraksi,
            ]);

            return $cek;
        }

        $prodiId = $skripsi->mahasiswa?->prodi_id;
        $kandidat = $this->kandidatSkripsi($skripsi, $prodiId);

        $hasil = $this->bandingkan($ekstraksi['teks'], $kandidat);

        $cek->update([
            'persentase' => $hasil['persentase'],
            'jumlah_kata_mirip' => $hasil['jumlah_kata_mirip'],
            'sumber' => $hasil['sumber'],
        ]);

        app(AuditLogService::class)->catat('cek_kemiripan_skripsi', CekKemiripan::class, $cek->id, null, [
            'persentase' => $cek->persentase,
            'jumlah_sumber' => count($cek->sumber ?? []),
        ]);

        return $cek->fresh();
    }

    public function ekstrakPengumpulan(PengumpulanTugas $pengumpulan): array
    {
        $unggahan = app(UnggahanService::class);
        $konten = null;

        if ($pengumpulan->file_drive_id) {
            $konten = $unggahan->unduhDariDrive($pengumpulan->file_drive_id);
        } elseif ($pengumpulan->file_path) {
            try {
                $konten = Storage::disk('unggahan')->get($pengumpulan->file_path);
            } catch (Throwable $e) {
                $konten = null;
            }
        }

        if ($konten === null && $pengumpulan->catatan) {
            $konten = $pengumpulan->catatan;
        }

        return $this->ekstrakDariKonten($konten, $pengumpulan->file_nama, $pengumpulan->file_mime);
    }

    public function ekstrakSkripsi(Skripsi $skripsi): array
    {
        $konten = null;

        if ($skripsi->file_revisi_final) {
            try {
                $konten = Storage::disk('unggahan')->get($skripsi->file_revisi_final);
            } catch (Throwable $e) {
                $konten = null;
            }
        }

        return $this->ekstrakDariKonten($konten, basename((string) $skripsi->file_revisi_final), null);
    }

    private function ekstrakDariKonten(?string $konten, ?string $nama, ?string $mime): array
    {
        if ($konten === null || $konten === '') {
            return [
                'teks' => null,
                'jumlah_kata' => 0,
                'status' => 'gagal',
                'pesan' => 'Berkas tidak ditemukan atau kosong.',
            ];
        }

        $nama = (string) ($nama ?? '');
        $mime = (string) ($mime ?? '');

        $teks = null;

        try {
            if (str_contains($mime, 'pdf') || str_ends_with(strtolower($nama), '.pdf')) {
                $parser = new PdfParser;
                $pdf = $parser->parseContent($konten);
                $teks = $pdf->getText();
            } elseif (str_contains($mime, 'wordprocessingml') || str_ends_with(strtolower($nama), '.docx')) {
                $teks = $this->ekstrakDocx($konten);
            } else {
                $teks = $konten;
            }
        } catch (Throwable $e) {
            return [
                'teks' => null,
                'jumlah_kata' => 0,
                'status' => 'gagal',
                'pesan' => 'Gagal mengekstrak teks: '.$e->getMessage(),
            ];
        }

        $teks = trim((string) $teks);

        if ($teks === '') {
            return [
                'teks' => null,
                'jumlah_kata' => 0,
                'status' => 'gagal',
                'pesan' => 'Teks dokumen kosong.',
            ];
        }

        if (mb_strlen($teks) > self::BATAS_KARAKTER) {
            return [
                'teks' => null,
                'jumlah_kata' => str_word_count($teks),
                'status' => 'gagal',
                'pesan' => 'Dokumen terlalu panjang. Pecah menjadi dokumen lebih kecil (maksimal '.self::BATAS_KARAKTER.' karakter).',
            ];
        }

        return [
            'teks' => $teks,
            'jumlah_kata' => str_word_count($teks),
            'status' => 'berhasil',
            'pesan' => null,
        ];
    }

    private function ekstrakDocx(string $konten): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($tmp, $konten);

        $zip = new ZipArchive;
        if ($zip->open($tmp) !== true) {
            @unlink($tmp);
            throw new \RuntimeException('Berkas DOCX tidak dapat dibuka.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmp);

        if ($xml === false) {
            throw new \RuntimeException('word/document.xml tidak ditemukan.');
        }

        $dom = new \DOMDocument;
        $dom->loadXML($xml);
        $paragraf = $dom->getElementsByTagName('p');
        $teks = [];
        foreach ($paragraf as $p) {
            $potongan = [];
            foreach ($p->getElementsByTagName('t') as $t) {
                $potongan[] = $t->nodeValue;
            }
            $teks[] = implode('', $potongan);
        }

        return implode("\n", $teks);
    }

    private function kandidatPengumpulan(PengumpulanTugas $pengumpulan, ?int $prodiId): array
    {
        $hasil = [];
        $semua = PengumpulanTugas::query()
            ->where('id', '!=', $pengumpulan->id)
            ->with(['mahasiswa', 'tugas.kelas.mataKuliah.prodi', 'tugas.kelas.tahunAkademik'])
            ->get();

        foreach ($semua as $kandidat) {
            $kelasKandidat = $kandidat->tugas?->kelas;
            if ($kelasKandidat === null) {
                continue;
            }

            $samaKelas = $kelasKandidat->id === $pengumpulan->tugas->kelas->id;
            $samaProdi = $prodiId !== null && $kelasKandidat->mataKuliah?->prodi_id === $prodiId;

            if (! $samaKelas && ! $samaProdi) {
                continue;
            }

            $ekstraksi = $this->ekstrakPengumpulan($kandidat);
            if ($ekstraksi['status'] !== 'berhasil' || $ekstraksi['teks'] === null) {
                continue;
            }

            $hasil[] = [
                'id' => 'pengumpulan:'.$kandidat->id,
                'label' => ($kandidat->mahasiswa?->nama ?? 'Mahasiswa').' - '.($kandidat->tugas?->judul ?? 'Tugas'),
                'teks' => $ekstraksi['teks'],
            ];
        }

        $skripsiList = Skripsi::query()
            ->whereNotNull('file_revisi_final')
            ->with('mahasiswa.prodi')
            ->get();

        foreach ($skripsiList as $skripsi) {
            if ($prodiId !== null && $skripsi->mahasiswa?->prodi_id !== $prodiId) {
                continue;
            }

            $ekstraksi = $this->ekstrakSkripsi($skripsi);
            if ($ekstraksi['status'] !== 'berhasil' || $ekstraksi['teks'] === null) {
                continue;
            }

            $hasil[] = [
                'id' => 'skripsi:'.$skripsi->id,
                'label' => ($skripsi->mahasiswa?->nama ?? 'Mahasiswa').' - Skripsi',
                'teks' => $ekstraksi['teks'],
            ];
        }

        return $hasil;
    }

    private function kandidatSkripsi(Skripsi $skripsi, ?int $prodiId): array
    {
        $hasil = [];

        $skripsiList = Skripsi::query()
            ->where('id', '!=', $skripsi->id)
            ->whereNotNull('file_revisi_final')
            ->with('mahasiswa.prodi')
            ->get();

        foreach ($skripsiList as $kandidat) {
            if ($prodiId !== null && $kandidat->mahasiswa?->prodi_id !== $prodiId) {
                continue;
            }

            $ekstraksi = $this->ekstrakSkripsi($kandidat);
            if ($ekstraksi['status'] !== 'berhasil' || $ekstraksi['teks'] === null) {
                continue;
            }

            $hasil[] = [
                'id' => 'skripsi:'.$kandidat->id,
                'label' => ($kandidat->mahasiswa?->nama ?? 'Mahasiswa').' - Skripsi',
                'teks' => $ekstraksi['teks'],
            ];
        }

        $pengumpulanList = PengumpulanTugas::query()
            ->with(['mahasiswa', 'tugas.kelas.mataKuliah.prodi'])
            ->get();

        foreach ($pengumpulanList as $pengumpulan) {
            $prodiKandidat = $pengumpulan->tugas?->kelas?->mataKuliah?->prodi_id;
            if ($prodiId !== null && $prodiKandidat !== $prodiId) {
                continue;
            }

            $ekstraksi = $this->ekstrakPengumpulan($pengumpulan);
            if ($ekstraksi['status'] !== 'berhasil' || $ekstraksi['teks'] === null) {
                continue;
            }

            $hasil[] = [
                'id' => 'pengumpulan:'.$pengumpulan->id,
                'label' => ($pengumpulan->mahasiswa?->nama ?? 'Mahasiswa').' - '.($pengumpulan->tugas?->judul ?? 'Tugas'),
                'teks' => $ekstraksi['teks'],
            ];
        }

        return $hasil;
    }

    private function bandingkan(string $teks, array $kandidat): array
    {
        $shingleDasar = $this->shingle($teks);
        $setDasar = array_flip($shingleDasar);

        $sumber = [];
        $semuaShingleMirip = [];

        foreach ($kandidat as $item) {
            $shinglePembanding = $this->shingle($item['teks']);
            $setPembanding = array_flip($shinglePembanding);

            $irisan = array_intersect_key($setDasar, $setPembanding);
            $gabungan = array_merge($shingleDasar, $shinglePembanding);
            $gabunganUnik = array_unique($gabungan);

            $persentase = count($gabunganUnik) > 0
                ? (count($irisan) / count($gabunganUnik)) * 100
                : 0.0;

            $kutipan = array_slice(array_keys($irisan), 0, 3);

            $sumber[] = [
                'id' => $item['id'],
                'label' => $item['label'],
                'persentase' => round($persentase, 2),
                'kutipan' => $kutipan,
            ];

            foreach (array_keys($irisan) as $shingle) {
                $semuaShingleMirip[$shingle] = true;
            }
        }

        usort($sumber, fn ($a, $b) => $b['persentase'] <=> $a['persentase']);
        $sumber = array_slice($sumber, 0, 5);

        $persentaseTotal = count($shingleDasar) > 0
            ? (count($semuaShingleMirip) / count($shingleDasar)) * 100
            : 0.0;

        if ($persentaseTotal > 100) {
            $persentaseTotal = 100;
        }

        return [
            'persentase' => round($persentaseTotal, 2),
            'jumlah_kata_mirip' => count($semuaShingleMirip),
            'sumber' => $sumber,
        ];
    }

    private function shingle(string $teks): array
    {
        $kata = preg_split('/\s+/u', mb_strtolower($teks));
        $kata = array_values(array_filter($kata, fn ($k) => $k !== '' && ! in_array($k, self::STOPWORDS, true)));
        $kata = array_map(fn ($k) => preg_replace('/[^\p{L}\p{N}]/u', '', $k), $kata);
        $kata = array_values(array_filter($kata, fn ($k) => $k !== ''));

        $ukuran = 7;
        $hasil = [];
        $jumlah = count($kata);

        for ($i = 0; $i + $ukuran <= $jumlah; $i++) {
            $hasil[] = implode(' ', array_slice($kata, $i, $ukuran));
        }

        return array_values(array_unique($hasil));
    }
}
