<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Buku;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Peminjaman;
use App\Models\Pengumuman;
use App\Models\Prodi;
use App\Models\Surat;
use App\Models\TahunAkademik;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user();

        $statistik = [
            'mahasiswa_aktif' => Mahasiswa::aktif()->count(),
            'dosen' => Dosen::aktif()->count(),
            'prodi' => Prodi::count(),
            'mata_kuliah' => MataKuliah::count(),
        ];

        $mahasiswaTerbaru = Mahasiswa::with('prodi')
            ->latest('id')
            ->limit(5)
            ->get();

        $ringkasanPenunjang = [
            'buku' => Buku::count(),
            'pinjaman_aktif' => Peminjaman::aktif()->count(),
            'pinjaman_terlambat' => Peminjaman::terlambat()->count(),
            'aset' => Aset::where('status', '<>', 'dihapuskan')->count(),
            'aset_baik' => Aset::where('status', '<>', 'dihapuskan')->where('kondisi', 'baik')->count(),
            'aset_rusak_ringan' => Aset::where('status', '<>', 'dihapuskan')->where('kondisi', 'rusak_ringan')->count(),
            'aset_rusak_berat' => Aset::where('status', '<>', 'dihapuskan')->where('kondisi', 'rusak_berat')->count(),
            'surat_bulan_ini' => Surat::query()
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->count(),
            'pengumuman_terbit' => Pengumuman::untukPengguna($pengguna)->count(),
        ];

        $pengumumanAktif = Pengumuman::query()
            ->untukPengguna($pengguna)
            ->orderByDesc('tanggal_mulai')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'statistik' => $statistik,
            'mahasiswaTerbaru' => $mahasiswaTerbaru,
            'tahunAkademikAktif' => TahunAkademik::aktif()->first(),
            'ringkasanPenunjang' => $ringkasanPenunjang,
            'pengumumanAktif' => $pengumumanAktif,
        ]);
    }
}
