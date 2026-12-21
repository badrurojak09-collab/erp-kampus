<?php

namespace App\Http\Controllers;

use App\Http\Requests\QrisBuktiRequest;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\QrisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QrisPembayaranController extends Controller
{
    public function mulai(Request $request, Tagihan $tagihan, QrisService $qris): RedirectResponse
    {
        $this->authorize('view', $tagihan);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');
        abort_unless((int) $tagihan->mahasiswa_id === (int) $mahasiswa->id, 403);

        try {
            $pembayaran = $qris->mulai($tagihan, $mahasiswa);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('keuangan.qris.show', $pembayaran);
    }

    public function show(Request $request, Pembayaran $pembayaran, QrisService $qris): View
    {
        $this->authorize('view', $pembayaran);
        abort_unless($pembayaran->isQris(), 404);

        $pembayaran->load(['tagihan.mahasiswa.prodi', 'tagihan.jenisTagihan', 'tagihan.tahunAkademik', 'kuitansi']);

        return view('keuangan.qris.show', [
            'pembayaran' => $pembayaran,
            'qris' => $qris->pengaturan(),
            'sisaDetik' => $pembayaran->sisa_detik_qris,
        ]);
    }

    public function unggahBukti(QrisBuktiRequest $request, Pembayaran $pembayaran, QrisService $qris): RedirectResponse
    {
        $this->authorize('view', $pembayaran);

        try {
            $qris->unggahBukti($pembayaran, $request->file('bukti'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('keuangan.qris.show', $pembayaran)
            ->with('sukses', 'Bukti pembayaran QRIS terkirim dan menunggu verifikasi admin keuangan.');
    }
}
