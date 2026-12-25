<?php

namespace App\Services;

use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\JenisTagihan;
use App\Models\Kuitansi;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\Rtm;
use App\Models\Surat;
use App\Models\Tagihan;
use Illuminate\Support\Collection;

class PdfAuditService
{
    public function __construct(private PdfService $pdf, private QrCodeService $qr) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function targets(): array
    {
        return [
            ['key' => 'surat', 'modul' => 'Surat', 'nama' => 'Surat Keterangan', 'tipe_template' => 'surat'],
            ['key' => 'tagihan', 'modul' => 'Keuangan', 'nama' => 'Invoice / Tagihan', 'tipe_template' => 'keuangan'],
            ['key' => 'kuitansi', 'modul' => 'Keuangan', 'nama' => 'Kuitansi Pembayaran', 'tipe_template' => 'keuangan'],
            ['key' => 'label_qr', 'modul' => 'Perpustakaan', 'nama' => 'Label QR Eksemplar', 'tipe_template' => 'label'],
            ['key' => 'capaian_spmi', 'modul' => 'SPMI', 'nama' => 'Laporan Capaian Mutu', 'tipe_template' => 'surat'],
            ['key' => 'laporan_ami', 'modul' => 'AMI', 'nama' => 'Laporan AMI', 'tipe_template' => 'surat'],
            ['key' => 'laporan_rtm', 'modul' => 'RTM', 'nama' => 'Notulen RTM', 'tipe_template' => 'surat'],
        ];
    }

    public function templateSuratTersedia(): array
    {
        return array_keys((array) config('dokumen.templat_surat', []));
    }

    public function templateKeuanganTersedia(): array
    {
        return array_keys((array) config('dokumen.templat_keuangan', []));
    }

    /**
     * @return array{view: string, data: array<string, mixed>, html: string, bytes: string, halaman: int, footer: int, kop_jenis: bool, teks: string}
     */
    public function render(string $key, string $templateSurat, string $templateKeuangan): array
    {
        PengaturanSistem::setTemplateOverride([
            'templat_surat' => $templateSurat,
            'templat_keuangan' => $templateKeuangan,
        ]);

        try {
            [$view, $data] = $this->siapkan($key);
            $html = view($view, $data)->render();

            $respons = $this->pdf->render($view, $data, 'audit.pdf', true);
            $bytes = (string) $respons->getContent();

            return [
                'view' => $view,
                'data' => $data,
                'html' => $html,
                'bytes' => $bytes,
                'halaman' => $this->jumlahHalaman($bytes),
                'footer' => $this->jumlahFooter($bytes),
                'kop_jenis' => str_contains($html, 'class="kop-jenis"'),
                'qr_cukup' => $key !== 'label_qr' || (str_contains($html, 'width: 30mm') && str_contains($html, 'height: 30mm')),
                'qr_pt' => $this->ukuranQrPdf($bytes),
                'header_utuh' => ! str_contains($html, '...'),
                'teks' => $this->teksPdf($bytes),
            ];
        } finally {
            PengaturanSistem::setTemplateOverride(null);
        }
    }

    private function siapkan(string $key): array
    {
        return match ($key) {
            'surat' => ['surat.cetak', [
                'surat' => $this->suratContoh(),
                'mahasiswa' => null,
                'ipk' => null,
                'sksLulus' => 0,
                'tahunAkademik' => null,
                'verifikasiUrl' => null,
                'qrDataUri' => null,
            ]],
            'tagihan' => ['keuangan.tagihan.cetak', ['tagihan' => $this->tagihanContoh()]],
            'kuitansi' => ['keuangan.kuitansi.cetak', ['kuitansi' => $this->kuitansiContoh()]],
            'label_qr' => ['perpustakaan/label/pdf', ['items' => $this->labelContoh()]],
            'capaian_spmi' => ['spmi/laporan/capaian-pdf', ['capaian' => [[
                'kode' => 'SNP-AUDIT',
                'nama' => 'Standar Audit',
                'dasar_hukum' => 'Permendiktisaintek 39/2025',
                'jumlah' => 1,
                'total_target' => 100,
                'total_realisasi' => 80,
                'persentase' => 80.0,
                'tercapai' => 1,
                'belum' => 0,
            ]]]],
            'laporan_ami' => ['ami/laporan/pdf', ['rekap' => [], 'rincian' => []]],
            'laporan_rtm' => ['rtm/pdf', ['rtm' => $this->rtmContoh()]],
            default => throw new \InvalidArgumentException('Dokumen audit tidak dikenal: '.$key),
        };
    }

    private function suratContoh(): Surat
    {
        $surat = new Surat;
        $surat->nomor_surat = 'SURAT/AUDIT/001';
        $surat->tanggal = now();
        $surat->perihal = 'Surat Audit PDF';
        $surat->tujuan = 'Pengguna Uji';
        $surat->jenis_surat = 'lainnya';
        $surat->sifat = 'biasa';
        $surat->lampiran = null;

        return $surat;
    }

    private function tagihanContoh(): Tagihan
    {
        $prodi = new Prodi(['nama' => 'Prodi Uji']);
        $mahasiswa = new Mahasiswa(['nama' => 'Mahasiswa Uji', 'nim' => '2023001', 'angkatan' => 2023]);
        $mahasiswa->prodi = $prodi;

        $jenis = new JenisTagihan(['nama' => 'SPP', 'denda_nominal' => 0, 'denda_persen' => 0]);

        $tagihan = new Tagihan;
        $tagihan->nomor = 'INV/AUDIT/001';
        $tagihan->status = 'belum_bayar';
        $tagihan->nominal = 1250000;
        $tagihan->potongan = 0;
        $tagihan->jatuh_tempo = now()->addDays(10);
        $tagihan->mahasiswa = $mahasiswa;
        $tagihan->jenisTagihan = $jenis;
        $tagihan->setRelation('pembayaran', collect([]));

        return $tagihan;
    }

    private function kuitansiContoh(): Kuitansi
    {
        $tagihan = $this->tagihanContoh();

        $pembayaran = new Pembayaran;
        $pembayaran->nomor_referensi = 'REF-AUDIT';
        $pembayaran->metode = 'transfer';
        $pembayaran->tanggal_bayar = now();
        $pembayaran->nominal = 1250000;
        $pembayaran->status = 'terverifikasi';
        $pembayaran->tagihan = $tagihan;

        $kuitansi = new Kuitansi;
        $kuitansi->nomor = 'KW/AUDIT/001';
        $kuitansi->tanggal = now();
        $kuitansi->pembayaran = $pembayaran;

        return $kuitansi;
    }

    private function labelContoh(): Collection
    {
        $buku = new Buku(['judul' => 'Buku Audit', 'lokasi_rak' => 'Rak 1']);
        $eksemplar = new EksemplarBuku(['kode_inventaris' => 'EKS-AUDIT-001', 'lokasi_rak' => null]);
        $eksemplar->buku = $buku;

        return collect([['eksemplar' => $eksemplar, 'qr' => $this->qr->dataUri('EKS-AUDIT-001', 200)]]);
    }

    private function rtmContoh(): Rtm
    {
        $rtm = new Rtm;
        $rtm->tanggal = now();
        $rtm->agenda = 'Agenda Audit PDF';
        $rtm->peserta = 'Pimpinan';
        $rtm->notulen = 'Notulen audit.';
        $rtm->tahunAkademik = null;
        $rtm->setRelation('tindakLanjut', collect([]));

        return $rtm;
    }

    private function jumlahHalaman(string $isi): int
    {
        $teks = $isi;

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $isi, $cocok)) {
            foreach ($cocok[1] as $stream) {
                $hasil = @gzuncompress($stream);
                if ($hasil !== false) {
                    $teks .= "\n".$hasil;
                }
            }
        }

        preg_match_all('/\/Type\s*\/Page\b/', $teks, $halaman);

        return count($halaman[0]);
    }

    private function jumlahFooter(string $isi): int
    {
        $teks = $this->teksPdf($isi);

        return substr_count($teks, 'Halaman');
    }

    private function ukuranQrPdf(string $bytes): float
    {
        $teks = $this->teksPdf($bytes);

        if (preg_match('/([\d.]+) 0 0 [\d.]+ [\d.]+ [\d.]+ cm \/I\d+ Do/', $teks, $cocok)) {
            return (float) $cocok[1];
        }

        return 0.0;
    }

    private function teksPdf(string $isi): string
    {
        $teks = str_replace("\0", '', $isi);

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $isi, $cocok)) {
            foreach ($cocok[1] as $stream) {
                $hasil = @gzuncompress($stream);
                if ($hasil !== false) {
                    $teks .= "\n".str_replace("\0", '', $hasil);
                }
            }
        }

        return $teks;
    }
}
