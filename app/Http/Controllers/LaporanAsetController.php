<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use Illuminate\View\View;

class LaporanAsetController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Aset::class);

        $perKategori = Aset::query()
            ->selectRaw('kategori, COUNT(*) as jumlah')
            ->selectRaw("SUM(CASE WHEN kondisi = 'baik' THEN 1 ELSE 0 END) as baik")
            ->selectRaw("SUM(CASE WHEN kondisi = 'rusak_ringan' THEN 1 ELSE 0 END) as rusak_ringan")
            ->selectRaw("SUM(CASE WHEN kondisi = 'rusak_berat' THEN 1 ELSE 0 END) as rusak_berat")
            ->selectRaw('SUM(harga_perolehan) as nilai')
            ->selectRaw("SUM(CASE WHEN status <> 'dihapuskan' THEN harga_perolehan ELSE 0 END) as nilai_aktif")
            ->groupBy('kategori')
            ->orderBy('kategori')
            ->get();

        return view('inventaris.laporan.index', [
            'perKategori' => $perKategori,
            'totalAset' => Aset::count(),
            'totalNilai' => (float) Aset::sum('harga_perolehan'),
            'totalNilaiAktif' => (float) Aset::where('status', '<>', 'dihapuskan')->sum('harga_perolehan'),
            'jumlahDihapuskan' => Aset::where('status', 'dihapuskan')->count(),
        ]);
    }
}
