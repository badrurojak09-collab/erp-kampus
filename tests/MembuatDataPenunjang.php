<?php

namespace Tests;

use App\Models\AnggotaPerpustakaan;
use App\Models\Aset;
use App\Models\Buku;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PengaturanPerpustakaan;
use App\Models\Pengumuman;

trait MembuatDataPenunjang
{
    protected int $urutBuku = 0;

    protected int $urutAset = 0;

    protected int $urutAnggota = 0;

    protected function buatPengaturan(array $data = []): PengaturanPerpustakaan
    {
        $pengaturan = PengaturanPerpustakaan::aktif();
        $pengaturan->update(array_merge([
            'denda_per_hari' => 1000,
            'maks_pinjam' => 3,
            'lama_pinjam_hari' => 7,
        ], $data));

        return $pengaturan->fresh();
    }

    protected function buatBuku(array $data = []): Buku
    {
        $this->urutBuku++;

        return Buku::create(array_merge([
            'judul' => 'Buku Uji '.$this->urutBuku,
            'pengarang' => 'Pengarang '.$this->urutBuku,
            'penerbit' => 'Penerbit Uji',
            'tahun' => 2020,
            'isbn' => '978-000-000-'.str_pad((string) $this->urutBuku, 4, '0', STR_PAD_LEFT),
            'kategori' => 'Informatika',
            'jumlah_salinan' => 3,
            'salinan_tersedia' => 3,
        ], $data));
    }

    protected function buatAnggotaMahasiswa(Mahasiswa $mahasiswa, array $data = []): AnggotaPerpustakaan
    {
        $this->urutAnggota++;

        return AnggotaPerpustakaan::create(array_merge([
            'nomor_anggota' => 'AGT-'.str_pad((string) $this->urutAnggota, 4, '0', STR_PAD_LEFT),
            'tipe' => 'mahasiswa',
            'mahasiswa_id' => $mahasiswa->id,
            'aktif' => true,
            'tanggal_daftar' => now()->subMonth()->toDateString(),
        ], $data));
    }

    protected function buatAnggotaDosen(Dosen $dosen, array $data = []): AnggotaPerpustakaan
    {
        $this->urutAnggota++;

        return AnggotaPerpustakaan::create(array_merge([
            'nomor_anggota' => 'AGT-'.str_pad((string) $this->urutAnggota, 4, '0', STR_PAD_LEFT),
            'tipe' => 'dosen',
            'dosen_id' => $dosen->id,
            'aktif' => true,
            'tanggal_daftar' => now()->subMonth()->toDateString(),
        ], $data));
    }

    protected function buatAset(array $data = []): Aset
    {
        $this->urutAset++;

        return Aset::create(array_merge([
            'kode_aset' => 'AST-UJI-'.str_pad((string) $this->urutAset, 3, '0', STR_PAD_LEFT),
            'nama' => 'Aset Uji '.$this->urutAset,
            'kategori' => 'Elektronik',
            'lokasi' => 'Ruang Uji',
            'tanggal_perolehan' => '2024-01-10',
            'harga_perolehan' => 5000000,
            'kondisi' => 'baik',
            'status' => 'tersedia',
        ], $data));
    }

    protected function buatPengumuman(array $data = []): Pengumuman
    {
        return Pengumuman::create(array_merge([
            'judul' => 'Pengumuman Uji '.uniqid(),
            'isi' => 'Isi pengumuman uji untuk pengujian fitur.',
            'target' => 'semua',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_berakhir' => now()->addDays(7)->toDateString(),
            'status' => 'terbit',
        ], $data));
    }
}
