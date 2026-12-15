<?php

namespace Tests;

use App\Models\AkreditasiProdi;
use App\Models\GelombangPmb;
use App\Models\JalurPmb;
use App\Models\PendaftaranPmb;
use App\Models\PengaturanPmb;
use App\Models\Prodi;
use App\Services\PmbService;

trait MembuatDataPmb
{
    protected int $urutPmb = 0;

    protected function buatGelombang(array $data = []): GelombangPmb
    {
        $this->urutPmb++;

        return GelombangPmb::create(array_merge([
            'nama' => 'Gelombang Uji '.$this->urutPmb,
            'tahun' => 2026,
            'tanggal_buka' => today()->subDays(10)->toDateString(),
            'tanggal_tutup' => today()->addDays(10)->toDateString(),
            'kuota' => 50,
            'daya_tampung' => 3,
            'is_aktif' => true,
        ], $data));
    }

    protected function buatJalur(array $data = []): JalurPmb
    {
        $this->urutPmb++;

        return JalurPmb::create(array_merge([
            'kode' => 'JALUR'.$this->urutPmb,
            'nama' => 'Jalur Uji '.$this->urutPmb,
            'biaya_pendaftaran' => 250000,
            'is_aktif' => true,
        ], $data));
    }

    protected function aturPengaturanPmb(array $data = []): PengaturanPmb
    {
        $pengaturan = PengaturanPmb::aktif();
        $pengaturan->update(array_merge([
            'bobot_rapor' => 40,
            'bobot_tes' => 60,
            'daftar_ulang_mulai' => today()->subDay()->toDateString(),
            'daftar_ulang_selesai' => today()->addDays(7)->toDateString(),
            'biaya_daftar_ulang' => 500000,
        ], $data));

        return $pengaturan->fresh();
    }

    protected function dataPendaftaran(GelombangPmb $gelombang, JalurPmb $jalur, Prodi $prodi1, ?Prodi $prodi2 = null, array $data = []): array
    {
        $this->urutPmb++;
        $n = $this->urutPmb;

        return array_merge([
            'gelombang_id' => $gelombang->id,
            'jalur_id' => $jalur->id,
            'prodi_pilihan_1_id' => $prodi1->id,
            'prodi_pilihan_2_id' => $prodi2?->id,
            'nama' => 'Calon Uji '.$n,
            'nik' => '3273010101'.str_pad((string) $n, 6, '0', STR_PAD_LEFT),
            'nisn' => '001234'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2008-05-15',
            'asal_sekolah' => 'SMA Negeri 1 Uji',
            'jurusan_sekolah' => 'IPA',
            'kota' => 'Bandung',
            'nama_orang_tua' => 'Orang Tua Uji',
            'kontak_orang_tua' => '081234567890',
            'alamat' => 'Jl. Uji No. 1',
            'email' => 'calon'.$n.'@uji.test',
            'telepon' => '081234567891',
        ], $data);
    }

    protected function buatPendaftaran(GelombangPmb $gelombang, JalurPmb $jalur, Prodi $prodi1, ?Prodi $prodi2 = null, array $data = []): PendaftaranPmb
    {
        return app(PmbService::class)->daftar($this->dataPendaftaran($gelombang, $jalur, $prodi1, $prodi2, $data));
    }

    protected function buatPendaftaranLulus(GelombangPmb $gelombang, JalurPmb $jalur, Prodi $prodi1, float $rapor = 80, float $tes = 90, array $data = []): PendaftaranPmb
    {
        $service = app(PmbService::class);
        $pendaftaran = $this->buatPendaftaran($gelombang, $jalur, $prodi1, null, $data);
        $service->verifikasi($pendaftaran);
        $service->simpanSkor($pendaftaran, $rapor, $tes);
        $service->hitungPeringkat($gelombang);
        $service->tetapkanStatus($gelombang);

        $pendaftaran->refresh();

        if ($pendaftaran->status !== 'lulus') {
            $pendaftaran->update(['status' => 'lulus']);
        }

        return $pendaftaran->fresh();
    }

    protected function buatAkreditasiProdi(Prodi $prodi, array $data = []): AkreditasiProdi
    {
        return AkreditasiProdi::create(array_merge([
            'prodi_id' => $prodi->id,
            'peringkat' => 'Baik Sekali',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => '001/SK/UJI/2026',
            'tanggal_sk' => today()->subYear()->toDateString(),
            'masa_berlaku_akhir' => today()->addYears(2)->toDateString(),
        ], $data));
    }
}
