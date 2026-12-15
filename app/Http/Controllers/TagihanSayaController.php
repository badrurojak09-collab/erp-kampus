<?php

namespace App\Http\Controllers;

use App\Models\Tagihan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagihanSayaController extends Controller
{
    public function index(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $tagihan = Tagihan::query()
            ->with(['jenisTagihan', 'tahunAkademik', 'pembayaran.kuitansi'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->orderByDesc('tahun_akademik_id')
            ->orderBy('jatuh_tempo')
            ->paginate(15);

        $semua = Tagihan::query()
            ->with(['pembayaran', 'jenisTagihan'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->get();

        return view('keuangan.tagihan.saya', [
            'mahasiswa' => $mahasiswa,
            'tagihan' => $tagihan,
            'totalTunggakan' => (float) $semua->whereIn('status', ['belum_bayar', 'sebagian'])
                ->sum(fn (Tagihan $item) => $item->sisa()),
            'totalTagihan' => (float) $semua->sum(fn (Tagihan $item) => $item->total()),
            'totalDibayar' => (float) $semua->sum(fn (Tagihan $item) => $item->totalDibayar()),
        ]);
    }
}
