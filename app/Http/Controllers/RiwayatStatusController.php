<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\RiwayatStatusMahasiswa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatStatusController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna->isAdminAkademik() || $pengguna->isOperatorProdi(), 403);

        $daftarRiwayat = RiwayatStatusMahasiswa::query()
            ->with(['mahasiswa.prodi', 'pengguna'])
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id),
            ))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('q'), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('nama', 'like', '%'.$request->query('q').'%')
                    ->orWhere('nim', 'like', '%'.$request->query('q').'%'),
            ))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('siakad.riwayat-status.index', [
            'daftarRiwayat' => $daftarRiwayat,
            'kataKunci' => $request->query('q'),
            'statusTerpilih' => $request->query('status'),
            'pilihanStatus' => Mahasiswa::STATUS,
        ]);
    }
}
