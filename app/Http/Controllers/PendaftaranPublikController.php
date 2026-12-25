<?php

namespace App\Http\Controllers;

use App\Http\Requests\PendaftaranPublikRequest;
use App\Models\GelombangPmb;
use App\Models\JalurPmb;
use App\Models\PendaftaranPmb;
use App\Models\PengaturanPmb;
use App\Models\Prodi;
use App\Services\PmbService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PendaftaranPublikController extends Controller
{
    public function create(): View
    {
        return view('pmb.publik.daftar', [
            'gelombang' => GelombangPmb::buka()->orderBy('tanggal_tutup')->get(),
            'jalur' => JalurPmb::where('is_aktif', true)->orderBy('nama')->get(),
            'prodi' => Prodi::aktif()->orderBy('nama')->get(),
            'cadanganPersen' => (int) (PengaturanPmb::aktif()->persen_cadangan ?? config('pmb.cadangan_persen', 20)),
        ]);
    }

    public function store(PendaftaranPublikRequest $request, PmbService $service): RedirectResponse
    {
        $berkas = [
            'berkas_ijazah' => $request->file('berkas_ijazah'),
            'berkas_rapor' => $request->file('berkas_rapor'),
            'berkas_foto' => $request->file('berkas_foto'),
        ];

        $pendaftaran = $service->daftar($request->validated(), $berkas);

        return redirect()
            ->route('pmb.publik.create')
            ->with('nomor_pendaftaran', $pendaftaran->nomor_pendaftaran)
            ->with('sukses', 'Pendaftaran berhasil dikirim. Simpan nomor pendaftaran Anda untuk mengecek status.');
    }

    public function status(Request $request, PmbService $service): View
    {
        $service->tandaiGugurOtomatis();

        $nomor = strtoupper(trim((string) $request->query('nomor_pendaftaran', '')));
        $tanggal = trim((string) $request->query('tanggal_lahir', ''));
        $dicari = $nomor !== '' || $tanggal !== '';
        $pendaftaran = null;

        if ($dicari) {
            $request->validate([
                'nomor_pendaftaran' => ['required', 'string', 'max:40'],
                'tanggal_lahir' => ['required', 'date'],
            ], [], [
                'nomor_pendaftaran' => 'nomor pendaftaran',
                'tanggal_lahir' => 'tanggal lahir',
            ]);

            $pendaftaran = PendaftaranPmb::with(['gelombang', 'jalur', 'prodiPilihan1', 'prodiPilihan2', 'mahasiswa'])
                ->where('nomor_pendaftaran', $nomor)
                ->whereDate('tanggal_lahir', Carbon::parse($tanggal)->toDateString())
                ->first();

            if ($pendaftaran) {
                $pendaftaran = $service->pastikanKodeDaftarUlang($pendaftaran)
                    ->load(['gelombang', 'jalur', 'prodiPilihan1', 'prodiPilihan2', 'mahasiswa']);
            }
        }

        return view('pmb.publik.status', [
            'pendaftaran' => $pendaftaran,
            'dicari' => $dicari,
            'nomor' => $nomor,
            'tanggal' => $tanggal,
            'pengaturan' => $service->pengaturan(),
        ]);
    }

    public function daftarUlang(Request $request, PmbService $service): RedirectResponse
    {
        $data = $request->validate([
            'nomor_pendaftaran' => ['required', 'string', 'max:40'],
            'tanggal_lahir' => ['required', 'date'],
            'kode_daftar_ulang' => ['nullable', 'string', 'max:30'],
        ], [], [
            'nomor_pendaftaran' => 'nomor pendaftaran',
            'tanggal_lahir' => 'tanggal lahir',
            'kode_daftar_ulang' => 'kode daftar ulang',
        ]);

        $nomor = strtoupper(trim($data['nomor_pendaftaran']));

        $pendaftaran = PendaftaranPmb::where('nomor_pendaftaran', $nomor)
            ->whereDate('tanggal_lahir', Carbon::parse($data['tanggal_lahir'])->toDateString())
            ->first();

        if (! $pendaftaran) {
            return back()->withErrors(['daftar_ulang' => 'Data pendaftaran tidak ditemukan.']);
        }

        if (! empty($data['kode_daftar_ulang'])) {
            $hasil = $service->verifikasiDaftarUlangDenganKode($pendaftaran, $data['kode_daftar_ulang']);

            return redirect()
                ->route('pmb.publik.status', [
                    'nomor_pendaftaran' => $nomor,
                    'tanggal_lahir' => $data['tanggal_lahir'],
                ])
                ->with('sukses', 'Daftar ulang terverifikasi. NIM Anda '.$hasil->nim.'. Pembayaran daftar ulang sudah tercatat di modul keuangan.');
        }

        $service->konfirmasiDaftarUlang($pendaftaran);

        return redirect()
            ->route('pmb.publik.status', [
                'nomor_pendaftaran' => $nomor,
                'tanggal_lahir' => $data['tanggal_lahir'],
            ])
            ->with('sukses', 'Konfirmasi daftar ulang diterima. Selesaikan pembayaran biaya daftar ulang dan tunggu verifikasi admin PMB.');
    }
}
