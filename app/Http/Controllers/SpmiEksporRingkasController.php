<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiInstitusi;
use App\Models\AmiChecklistButir;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\MasterMutu;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\SpmiDokumen;
use App\Models\SpmiPpepItem;
use App\Models\SpmiSiklus;
use App\Models\SpmiStandar;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpmiEksporRingkasController extends Controller
{
    public function csv(): StreamedResponse
    {
        $this->pastikanStafMutu();

        $baris = [];

        foreach ($this->ringkasanStandar() as $item) {
            $baris[] = ['standar', $item['kode'], $item['nama'], trim(($item['kategori'] ?? '').' | '.($item['dasar_hukum'] ?? ''))];
        }

        foreach (SpmiDokumen::orderBy('kode')->get() as $item) {
            $baris[] = ['dokumen', $item->kode ?? '-', $item->judul, $item->label_jenis.' | '.$item->label_status.' | '.($item->dasar_hukum ?? '')];
        }

        foreach (SpmiPpepItem::with(['siklus', 'standar'])->get() as $item) {
            $baris[] = ['siklus_ppep', $item->siklus?->nama ?? '-', $item->standar?->kode ?? '-', 'target='.($item->target ?? '-').' realisasi='.($item->realisasi ?? '-').' tercapai='.($item->tercapai === null ? '-' : ($item->tercapai ? 'ya' : 'tidak'))];
        }

        foreach (AmiTemuan::with(['periode', 'standar'])->get() as $item) {
            $baris[] = ['temuan_ami', $item->periode?->nama ?? '-', $item->standar?->kode ?? '-', $item->label_kategori.' | '.$item->label_status.' | '.$item->uraian];
        }

        foreach ($this->ringkasanAkreditasi() as $item) {
            $baris[] = ['akreditasi', $item['unit'], $item['peringkat'], $item['lembaga'].' | SK '.$item['nomor_sk'].' | berlaku '.$item['masa_berlaku_akhir'].' | '.$item['status'].' | '.($item['dasar_hukum'] ?? '')];
        }

        foreach (AmiChecklistButir::with(['standar', 'jawabanMaster'])->orderBy('urutan')->get() as $item) {
            $baris[] = ['checklist_ami', $item->standar?->kode ?? '-', $item->kode ?? '-', $item->pertanyaan.' | '.$item->label_jenis_jawaban];
        }

        return $this->unduhCsv(
            'ekspor-ringkas-spmi.csv',
            ['modul', 'kode', 'nama', 'keterangan'],
            $baris,
        );
    }

    public function json(): JsonResponse
    {
        $this->pastikanStafMutu();

        $sistem = PengaturanSistem::aktif();

        return response()->json([
            'institusi' => [
                'nama' => $sistem->nama_institusi,
                'jenis' => $sistem->jenis_perguruan_tinggi,
                'alamat' => $sistem->alamat,
                'telepon' => $sistem->telepon,
                'email' => $sistem->email,
            ],
            'standar' => $this->ringkasanStandar(),
            'dokumen' => SpmiDokumen::orderBy('kode')->get()->map(fn (SpmiDokumen $item) => [
                'kode' => $item->kode,
                'judul' => $item->judul,
                'jenis' => $item->jenis,
                'status' => $item->status,
                'dasar_hukum' => $item->dasar_hukum,
            ])->all(),
            'siklus' => SpmiSiklus::with('items')->orderByDesc('id')->get()->map(fn (SpmiSiklus $item) => [
                'nama' => $item->nama,
                'periode' => $item->periode,
                'status' => $item->status,
                'jumlah_item' => $item->items->count(),
            ])->all(),
            'ami' => AmiPeriode::withCount('temuan')->orderByDesc('tahun')->get()->map(fn (AmiPeriode $item) => [
                'nama' => $item->nama,
                'tahun' => $item->tahun,
                'status' => $item->status,
                'jumlah_temuan' => $item->temuan_count,
            ])->all(),
            'akreditasi' => $this->ringkasanAkreditasi(),
            'checklist_butir' => AmiChecklistButir::with(['standar', 'jawabanMaster'])->orderBy('urutan')->get()->map(fn (AmiChecklistButir $item) => [
                'standar' => $item->standar?->kode,
                'kode' => $item->kode,
                'pertanyaan' => $item->pertanyaan,
                'jenis_jawaban' => $item->jenis_jawaban,
                'bobot' => (float) $item->bobot,
                'dasar_hukum' => $item->dasar_hukum,
            ])->all(),
            'master_acuan' => MasterMutu::orderBy('jenis')->orderBy('urutan')->get()->map(fn (MasterMutu $item) => [
                'jenis' => $item->jenis,
                'kode' => $item->kode,
                'nama' => $item->nama,
                'nilai' => $item->nilai,
            ])->all(),
            'catatan' => 'Ekspor ringkas data SPMI & AMI untuk pelaporan internal dan persiapan sinkronisasi. Ini belum merupakan API resmi PDDikti.',
        ], 200, [
            'Content-Disposition' => 'attachment; filename="ekspor-ringkas-spmi.json"',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ringkasanStandar(): array
    {
        return SpmiStandar::withCount('indikator')->orderBy('nomor_urut')->orderBy('kode')->get()->map(fn (SpmiStandar $item) => [
            'kode' => $item->kode,
            'nama' => $item->nama,
            'kategori' => $item->label_kategori,
            'dasar_hukum' => $item->dasar_hukum,
            'jumlah_indikator' => $item->indikator_count,
            'is_aktif' => $item->is_aktif,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ringkasanAkreditasi(): array
    {
        $baris = [];
        $institusi = AkreditasiInstitusi::aktif();

        if ($institusi->peringkat) {
            $baris[] = [
                'unit' => 'Institusi',
                'peringkat' => $institusi->peringkat,
                'lembaga' => $institusi->lembaga,
                'nomor_sk' => $institusi->nomor_sk,
                'masa_berlaku_akhir' => $institusi->masa_berlaku_akhir?->format('Y-m-d'),
                'status' => $institusi->label_peringatan,
                'dasar_hukum' => $institusi->dasar_hukum,
            ];
        }

        foreach (Prodi::with('akreditasiTerbaru')->orderBy('nama')->get() as $prodi) {
            $akreditasi = $prodi->akreditasiTerbaru;

            if (! $akreditasi) {
                continue;
            }

            $baris[] = [
                'unit' => $prodi->nama_lengkap,
                'peringkat' => $akreditasi->peringkat,
                'lembaga' => $akreditasi->lembaga,
                'nomor_sk' => $akreditasi->nomor_sk,
                'masa_berlaku_akhir' => $akreditasi->masa_berlaku_akhir?->format('Y-m-d'),
                'status' => $akreditasi->label_peringatan,
                'dasar_hukum' => $akreditasi->dasar_hukum,
            ];
        }

        return $baris;
    }
}
