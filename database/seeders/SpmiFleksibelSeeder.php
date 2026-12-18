<?php

namespace Database\Seeders;

use App\Models\AkreditasiBorang;
use App\Models\AkreditasiInstitusi;
use App\Models\AkreditasiProdi;
use App\Models\AmiChecklistButir;
use App\Models\AmiInstrumen;
use App\Models\AmiPeriode;
use App\Models\MasterMutu;
use App\Models\SpmiDokumen;
use App\Models\SpmiStandar;
use App\Models\SpmiStandarIndikator;
use App\Services\TemplatMutuService;
use Illuminate\Database\Seeder;

class SpmiFleksibelSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach (MasterMutu::dataAwal() as $item) {
            MasterMutu::firstOrCreate(
                ['jenis' => $item['jenis'], 'kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'nilai' => $item['nilai'],
                    'urutan' => $item['urutan'],
                    'is_aktif' => true,
                    'catatan' => $item['catatan'],
                    'dasar_hukum' => $item['dasar_hukum'],
                ],
            );
        }

        // Lengkapi rujukan aturan pada data contoh bila masih kosong.
        SpmiStandar::whereNull('dasar_hukum')->update(['dasar_hukum' => 'Permendiktisaintek 39/2025; Pedoman SPMI 2026']);
        SpmiStandarIndikator::whereNull('dasar_hukum')->update(['dasar_hukum' => 'Permendiktisaintek 39/2025']);
        SpmiDokumen::whereNull('dasar_hukum')->update(['dasar_hukum' => 'Pedoman SPMI 2026']);
        AmiInstrumen::whereNull('dasar_hukum')->update(['dasar_hukum' => 'Pedoman SPMI 2026']);
        AkreditasiBorang::whereNull('dasar_hukum')->update(['dasar_hukum' => 'IAPS 5.1 / IAPT 4.1']);
        AkreditasiProdi::whereNull('dasar_hukum')->update(['dasar_hukum' => 'PerBAN-PT 20/2025']);
        AkreditasiInstitusi::whereNull('dasar_hukum')->update(['dasar_hukum' => 'PerBAN-PT 20/2025']);

        app(TemplatMutuService::class)->pastikanBawaan();

        $periode = AmiPeriode::where('nama', 'AMI STMIK AL-FATH 2026/2027')->first();

        if ($periode) {
            $standar = SpmiStandar::whereIn('kode', ['SNP-1', 'SNP-2', 'SNP-3'])->get()->keyBy('kode');
            $jawabanSesuai = MasterMutu::where('jenis', 'jawaban_ami')->where('kode', 'sesuai')->first();
            $jawabanSebagian = MasterMutu::where('jenis', 'jawaban_ami')->where('kode', 'sebagian')->first();

            $butir = [
                ['kode' => 'CK-1', 'kode_standar' => 'SNP-1', 'pertanyaan' => 'Apakah tracer study lulusan tersedia dan diperbarui setiap tahun?', 'jenis_jawaban' => 'pilihan', 'jawaban' => $jawabanSesuai, 'bobot' => 2, 'wajib_bukti' => true, 'urutan' => 1],
                ['kode' => 'CK-2', 'kode_standar' => 'SNP-2', 'pertanyaan' => 'Apakah RPS seluruh mata kuliah memuat capaian pembelajaran dan ditandatangani dosen?', 'jenis_jawaban' => 'pilihan', 'jawaban' => $jawabanSesuai, 'bobot' => 2, 'wajib_bukti' => true, 'urutan' => 2],
                ['kode' => 'CK-3', 'kode_standar' => 'SNP-3', 'pertanyaan' => 'Apakah seluruh kelas menggunakan LMS untuk materi dan penilaian?', 'jenis_jawaban' => 'pilihan', 'jawaban' => $jawabanSebagian, 'bobot' => 2, 'wajib_bukti' => true, 'urutan' => 3],
                ['kode' => 'CK-4', 'kode_standar' => 'SNP-1', 'pertanyaan' => 'Berapa persen lulusan bekerja dalam 6 bulan setelah lulus?', 'jenis_jawaban' => 'angka', 'jawaban' => null, 'bobot' => 1, 'wajib_bukti' => false, 'urutan' => 4],
            ];

            foreach ($butir as $item) {
                AmiChecklistButir::firstOrCreate(
                    ['periode_id' => $periode->id, 'pertanyaan' => $item['pertanyaan']],
                    [
                        'standar_id' => $standar[$item['kode_standar']]?->id ?? null,
                        'indikator_id' => $standar[$item['kode_standar']]?->indikator->first()?->id ?? null,
                        'kode' => $item['kode'],
                        'jenis_jawaban' => $item['jenis_jawaban'],
                        'jawaban_master_id' => $item['jawaban']?->id,
                        'satuan' => $item['jenis_jawaban'] === 'angka' ? '%' : null,
                        'bobot' => $item['bobot'],
                        'wajib_bukti' => $item['wajib_bukti'],
                        'urutan' => $item['urutan'],
                        'is_aktif' => true,
                        'dasar_hukum' => 'Pedoman SPMI 2026',
                    ],
                );
            }
        }
    }
}
