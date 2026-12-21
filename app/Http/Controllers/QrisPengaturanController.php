<?php

namespace App\Http\Controllers;

use App\Http\Requests\QrisPengaturanRequest;
use App\Models\PengaturanSistem;
use App\Services\QrisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class QrisPengaturanController extends Controller
{
    public function edit(): View
    {
        $pengaturan = PengaturanSistem::aktif();
        abort_unless(request()->user()?->isAdminKeuangan(), 403);

        return view('keuangan.qris.pengaturan', [
            'pengaturan' => $pengaturan,
            'qris' => $pengaturan->qrisConfig(),
        ]);
    }

    public function update(QrisPengaturanRequest $request, QrisService $qris): RedirectResponse
    {
        $pengaturan = PengaturanSistem::aktif();
        abort_unless($request->user()?->isAdminKeuangan(), 403);

        $data = $request->safe()->only(['qris_nama_merchant', 'qris_nmid', 'qris_catatan', 'qris_batas_jam']);
        $data['qris_aktif'] = $request->boolean('qris_aktif');
        $data['qris_batas_jam'] = max(1, (int) ($data['qris_batas_jam'] ?? 24));

        $qris->simpanPengaturan($pengaturan, $data, $request->file('qris_gambar'), $request->boolean('hapus_qris_gambar'));

        return redirect()->route('keuangan.qris.pengaturan')->with('sukses', 'Pengaturan QRIS disimpan.');
    }
}
