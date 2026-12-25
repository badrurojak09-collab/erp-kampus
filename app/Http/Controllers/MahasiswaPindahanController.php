<?php

namespace App\Http\Controllers;

use App\Http\Requests\MahasiswaPindahanRequest;
use App\Models\AuditLog;
use App\Models\MahasiswaPindahan;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Services\MahasiswaPindahanService;
use App\Services\PdfService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MahasiswaPindahanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', MahasiswaPindahan::class);

        $pengguna = $request->user();

        $daftarPindahan = MahasiswaPindahan::query()
            ->with(['prodi', 'tahunAkademik', 'mahasiswa'])
            ->when($pengguna->isOperatorProdi(), function ($query) use ($pengguna) {
                if ($pengguna->prodi_id === null) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where('prodi_id', $pengguna->prodi_id);
                }
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = '%'.$request->query('q').'%';
                $query->where(function ($sub) use ($kata) {
                    $sub->where('nama', 'like', $kata)
                        ->orWhere('nim_asal', 'like', $kata)
                        ->orWhere('perguruan_tinggi_asal', 'like', $kata)
                        ->orWhere('prodi_asal', 'like', $kata);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('siakad.pindahan.index', [
            'daftarPindahan' => $daftarPindahan,
            'statusTerpilih' => $request->query('status'),
            'kataKunci' => $request->query('q'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', MahasiswaPindahan::class);

        return view('siakad.pindahan.form', array_merge([
            'pindahan' => new MahasiswaPindahan,
        ], $this->dataForm($request)));
    }

    public function store(MahasiswaPindahanRequest $request, MahasiswaPindahanService $service): RedirectResponse
    {
        $this->authorize('create', MahasiswaPindahan::class);

        $pengguna = $request->user();
        $data = $request->validated();

        if ($pengguna->isOperatorProdi()) {
            abort_if($pengguna->prodi_id === null, 403, 'Akun operator belum terhubung ke program studi.');
            $data['prodi_id'] = $pengguna->prodi_id;
        }

        $data = $this->unggahBerkas($request, $data);
        $service->simpan($data, $pengguna);

        return redirect()
            ->route('pindahan.index')
            ->with('sukses', 'Pengajuan mahasiswa pindahan berhasil disimpan sebagai draft.');
    }

    public function show(MahasiswaPindahan $pindahan): View
    {
        $this->authorize('view', $pindahan);

        $pindahan->load(['prodi', 'tahunAkademik', 'pengaju', 'verifikator', 'pemroses', 'mahasiswa.prodi', 'konversi']);

        $riwayatProses = AuditLog::query()
            ->with('user')
            ->where('model_type', MahasiswaPindahan::class)
            ->where('model_id', $pindahan->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return view('siakad.pindahan.show', [
            'pindahan' => $pindahan,
            'riwayatProses' => $riwayatProses,
        ]);
    }

    public function edit(Request $request, MahasiswaPindahan $pindahan): View
    {
        $this->authorize('update', $pindahan);

        return view('siakad.pindahan.form', array_merge([
            'pindahan' => $pindahan,
        ], $this->dataForm($request)));
    }

    public function update(
        MahasiswaPindahanRequest $request,
        MahasiswaPindahan $pindahan,
        MahasiswaPindahanService $service,
    ): RedirectResponse {
        $this->authorize('update', $pindahan);

        $pengguna = $request->user();
        $data = $request->validated();

        if ($pengguna->isOperatorProdi()) {
            abort_if($pengguna->prodi_id === null, 403, 'Akun operator belum terhubung ke program studi.');
            $data['prodi_id'] = $pengguna->prodi_id;
        }

        $data = $this->unggahBerkas($request, $data, $pindahan);
        $service->simpan($data, $pengguna, $pindahan);

        return redirect()
            ->route('pindahan.index')
            ->with('sukses', 'Pengajuan mahasiswa pindahan berhasil diperbarui.');
    }

    public function destroy(MahasiswaPindahan $pindahan, MahasiswaPindahanService $service): RedirectResponse
    {
        $this->authorize('delete', $pindahan);

        $service->hapus($pindahan);

        return redirect()
            ->route('pindahan.index')
            ->with('sukses', 'Pengajuan mahasiswa pindahan berhasil dihapus.');
    }

    public function ajukan(
        Request $request,
        MahasiswaPindahan $pindahan,
        MahasiswaPindahanService $service,
    ): RedirectResponse {
        $this->authorize('ajukan', $pindahan);

        $service->ajukan($pindahan, $request->user());

        return redirect()
            ->route('pindahan.show', $pindahan)
            ->with('sukses', 'Pengajuan berhasil diajukan dan menunggu verifikasi.');
    }

    public function verifikasi(
        Request $request,
        MahasiswaPindahan $pindahan,
        MahasiswaPindahanService $service,
    ): RedirectResponse {
        $this->authorize('verifikasi', $pindahan);

        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->verifikasi($pindahan, $request->user(), $validated['catatan_verifikasi'] ?? null);

        return redirect()
            ->route('pindahan.show', $pindahan)
            ->with('sukses', 'Pengajuan berhasil diverifikasi.');
    }

    public function setujui(
        Request $request,
        MahasiswaPindahan $pindahan,
        MahasiswaPindahanService $service,
    ): RedirectResponse {
        $this->authorize('setujui', $pindahan);

        $validated = $request->validate([
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        $service->setujui(
            $pindahan,
            $request->user(),
            $validated['nomor_sk'] ?? null,
            $validated['tanggal_sk'] ?? null,
        );

        return redirect()
            ->route('pindahan.show', $pindahan)
            ->with('sukses', 'Pengajuan disetujui. Data mahasiswa, NIM, dan akun telah dibuat.');
    }

    public function tolak(
        Request $request,
        MahasiswaPindahan $pindahan,
        MahasiswaPindahanService $service,
    ): RedirectResponse {
        $this->authorize('tolak', $pindahan);

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        $service->tolak($pindahan, $request->user(), $validated['alasan_penolakan']);

        return redirect()
            ->route('pindahan.show', $pindahan)
            ->with('sukses', 'Pengajuan mahasiswa pindahan ditolak.');
    }

    public function berkas(MahasiswaPindahan $pindahan, string $jenis): StreamedResponse
    {
        $this->authorize('view', $pindahan);

        $kolom = match ($jenis) {
            'transkrip' => 'transkrip',
            'surat_pindah' => 'surat_pindah',
            'akreditasi' => 'akreditasi',
            default => abort(404),
        };

        $path = $pindahan->{$kolom};
        $driveId = $pindahan->{$kolom.'_drive_id'} ?? null;

        if (empty($path) && $driveId) {
            return app(UnggahanService::class)->unduhDariDrive($driveId);
        }

        abort_if(empty($path) || ! Storage::disk('unggahan')->exists($path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('unggahan')->download($path);
    }

    public function buktiPdf(Request $request, MahasiswaPindahan $pindahan, PdfService $pdf): Response
    {
        $this->authorize('view', $pindahan);

        $pindahan->load(['prodi.fakultas', 'tahunAkademik', 'mahasiswa']);

        return $pdf->render(
            'siakad.pindahan.cetak-bukti',
            ['pindahan' => $pindahan],
            'bukti-pindahan-'.$pindahan->id.'.pdf',
            $request->boolean('unduh'),
        );
    }

    public function skPdf(Request $request, MahasiswaPindahan $pindahan, PdfService $pdf): Response
    {
        $this->authorize('view', $pindahan);

        abort_unless(
            $pindahan->status === 'disetujui',
            403,
            'Surat keputusan pindah hanya tersedia untuk pengajuan yang sudah disetujui.',
        );

        $pindahan->load(['prodi.fakultas', 'tahunAkademik', 'mahasiswa']);

        return $pdf->render(
            'siakad.pindahan.cetak-sk',
            ['pindahan' => $pindahan],
            'sk-pindah-'.$pindahan->id.'.pdf',
            $request->boolean('unduh'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Request $request): array
    {
        $pengguna = $request->user();

        $daftarProdi = $pengguna->isOperatorProdi()
            ? Prodi::aktif()->with('fakultas')->whereKey($pengguna->prodi_id)->orderBy('nama')->get()
            : Prodi::aktif()->with('fakultas')->orderBy('nama')->get();

        return [
            'daftarProdi' => $daftarProdi,
            'daftarTahunAkademik' => TahunAkademik::query()
                ->orderByDesc('tahun')
                ->orderByDesc('semester')
                ->get(),
            'tahunAktifId' => TahunAkademik::aktif()->value('id'),
            'hanyaProdiSendiri' => $pengguna->isOperatorProdi(),
            'prodiSendiriId' => $pengguna->prodi_id,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function unggahBerkas(
        Request $request,
        array $data,
        ?MahasiswaPindahan $pindahan = null,
    ): array {
        foreach (['transkrip', 'surat_pindah', 'akreditasi'] as $kolom) {
            if ($request->hasFile($kolom)) {
                $unggahan = app(UnggahanService::class);
                if ($unggahan->gdriveAktif()) {
                    $hasil = $unggahan->simpan($request->file($kolom), 'pindahan', now()->year);
                    $pathBaru = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                    $data[$kolom.'_drive_id'] = $hasil['drive_id'];
                    $data[$kolom.'_penyimpanan'] = $hasil['driver'];
                } else {
                    $pathBaru = $request->file($kolom)->store('pindahan', 'unggahan');
                    $data[$kolom.'_drive_id'] = null;
                    $data[$kolom.'_penyimpanan'] = 'lokal';
                }
                $pathLama = $pindahan?->{$kolom};

                if ($pathLama && $pathLama !== $pathBaru && Storage::disk('unggahan')->exists($pathLama)) {
                    Storage::disk('unggahan')->delete($pathLama);
                }

                $data[$kolom] = $pathBaru;
            } else {
                unset($data[$kolom]);
            }
        }

        return $data;
    }
}
