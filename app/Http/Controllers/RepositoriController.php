<?php

namespace App\Http\Controllers;

use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\RepositoriKarya;
use App\Models\Skripsi;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ExcelService;
use App\Services\RepositoriService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RepositoriController extends Controller
{
    public function __construct(private readonly RepositoriService $service) {}

    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $query = $this->filterQuery($request);

        if ($pengguna?->isMahasiswa()) {
            $query->where('diunggah_oleh_id', $pengguna->id);
        } elseif (! $pengguna?->isAdminAkademik() && ! $pengguna?->isOperatorProdi() && ! $pengguna?->hasRole('super_admin') && ! $pengguna?->isDosen()) {
            $query->where('status', 'terbit');
        }

        if (! $pengguna?->isAdminAkademik() && ! $pengguna?->isOperatorProdi() && ! $pengguna?->hasRole('super_admin')) {
            $query->where('status', 'terbit');
        }

        $karya = $query->latest()->paginate(15)->withQueryString();

        return view('repositori.index', [
            'karya' => $karya,
            'prodiList' => Prodi::orderBy('nama')->get(),
            'filter' => $request->only(['q', 'prodi_id', 'jenis_karya', 'tahun', 'kata_kunci']),
        ]);
    }

    public function create(Request $request): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna?->isMahasiswa() || $pengguna?->isAdminAkademik() || $pengguna?->hasRole('super_admin') || $pengguna?->isOperatorProdi(), 403);

        $skripsi = null;
        if ($pengguna->isMahasiswa() && $pengguna->mahasiswa) {
            $skripsi = Skripsi::query()
                ->where('mahasiswa_id', $pengguna->mahasiswa_id)
                ->whereIn('status', ['selesai', 'revisi', 'sidang'])
                ->latest()
                ->first();
        }

        return view('repositori.create', [
            'skripsi' => $skripsi,
            'prodiList' => Prodi::orderBy('nama')->get(),
            'ukuranMaks' => PengaturanSistem::repositoriUkuranMaksMb(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna !== null, 403);

        $ukuranMaks = PengaturanSistem::repositoriUkuranMaksMb() * 1024;
        $data = $request->validate([
            'jenis_karya' => ['required', 'string', 'max:40'],
            'judul' => ['required', 'string', 'max:300'],
            'abstrak' => ['nullable', 'string'],
            'kata_kunci' => ['nullable', 'string', 'max:500'],
            'bahasa' => ['nullable', 'string', 'max:10'],
            'tahun_terbit' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'skripsi_id' => ['nullable', 'integer', 'exists:skripsi,id'],
            'sumber_file' => ['required', 'in:unggah,link'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:'.$ukuranMaks],
            'link_url' => ['nullable', 'string', 'max:2000'],
            'akses' => ['nullable', 'in:internal,publik'],
            'embargo_sampai' => ['nullable', 'date'],
        ]);

        $sumber = $data['sumber_file'];
        $atribut = [
            'mahasiswa_id' => $pengguna->mahasiswa_id,
            'prodi_id' => $data['prodi_id'] ?? $pengguna->mahasiswa?->prodi_id,
            'tahun_akademik_id' => $pengguna->mahasiswa?->tahun_akademik_id,
            'jenis_karya' => $data['jenis_karya'],
            'judul' => $data['judul'],
            'abstrak' => $data['abstrak'] ?? null,
            'kata_kunci' => $data['kata_kunci'] ?? null,
            'bahasa' => $data['bahasa'] ?? 'id',
            'tahun_terbit' => $data['tahun_terbit'] ?? null,
            'skripsi_id' => $data['skripsi_id'] ?? null,
            'sumber_file' => $sumber,
            'status' => 'menunggu_verifikasi',
            'akses' => $data['akses'] ?? 'internal',
            'embargo_sampai' => $data['embargo_sampai'] ?? null,
            'diunggah_oleh_id' => $pengguna->id,
            'token_verifikasi' => Str::random(40),
        ];

        if ($sumber === 'unggah') {
            if (! $request->hasFile('file')) {
                return back()->withErrors(['file' => 'Berkas PDF wajib diunggah.'])->withInput();
            }
            $hasil = $this->service->simpanBerkas($request->file('file'), (int) now()->format('Y'));
            if (! ($hasil['berhasil'] ?? false)) {
                return back()->withErrors(['file' => 'Unggah berkas gagal.'])->withInput();
            }
            $atribut['file_penyimpanan'] = $hasil['penyimpanan'] ?? $hasil['driver'] ?? null;
            $atribut['file_path'] = $hasil['path'] ?? null;
            $atribut['file_drive_id'] = $hasil['file_id'] ?? $hasil['drive_id'] ?? null;
            $atribut['file_nama'] = $hasil['nama'] ?? $request->file('file')->getClientOriginalName();
            $atribut['file_mime'] = $hasil['mime'] ?? $request->file('file')->getMimeType();
            $atribut['file_ukuran'] = $request->file('file')->getSize();
            if (! empty($hasil['peringatan'])) {
                session()->flash('peringatan', $hasil['peringatan']);
            }
        } else {
            $klasifikasi = $this->service->klasifikasiLink($data['link_url'] ?? null);
            if (! $klasifikasi['valid']) {
                return back()->withErrors(['link_url' => $klasifikasi['pesan']])->withInput();
            }
            $atribut['link_url'] = $data['link_url'];
            $atribut['link_jenis'] = $klasifikasi['jenis'];
            $atribut['link_file_id'] = $klasifikasi['file_id'];
        }

        // Isi pembimbing dari skripsi bila ada.
        if (! empty($atribut['skripsi_id'])) {
            $skripsi = Skripsi::find($atribut['skripsi_id']);
            if ($skripsi) {
                $atribut['pembimbing1_id'] = $skripsi->dosen_pembimbing1_id;
                $atribut['pembimbing2_id'] = $skripsi->dosen_pembimbing2_id;
                $atribut['prodi_id'] = $atribut['prodi_id'] ?? $skripsi->mahasiswa?->prodi_id;
                $atribut['judul'] = $atribut['judul'] ?: $skripsi->judul;
            }
        }

        $karya = RepositoriKarya::create($atribut);

        app(AuditLogService::class)->catat('pengajuan_repositori', RepositoriKarya::class, $karya->id, null, ['status' => 'menunggu_verifikasi']);

        return redirect()->route('repositori.show', $karya)->with('sukses', 'Karya diajukan dan menunggu verifikasi.');
    }

    public function show(Request $request, RepositoriKarya $karya): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehLihat($pengguna, $karya), 403);

        if ($karya->status === 'terbit' && $this->aksesDiizinkan($pengguna, $karya)) {
            $karya->increment('jumlah_dilihat');
        }

        return view('repositori.show', [
            'karya' => $karya->fresh(),
            'bolehKelola' => $this->bolehKelola($pengguna, $karya),
            'bolehVerifikasi' => $this->bolehVerifikasi($pengguna, $karya),
        ]);
    }

    public function edit(Request $request, RepositoriKarya $karya): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehKelola($pengguna, $karya), 403);
        abort_unless(in_array($karya->status, ['draft', 'ditolak'], true), 403);

        return view('repositori.edit', [
            'karya' => $karya,
            'prodiList' => Prodi::orderBy('nama')->get(),
            'ukuranMaks' => PengaturanSistem::repositoriUkuranMaksMb(),
        ]);
    }

    public function update(Request $request, RepositoriKarya $karya): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehKelola($pengguna, $karya), 403);
        abort_unless(in_array($karya->status, ['draft', 'ditolak'], true), 403);

        $ukuranMaks = PengaturanSistem::repositoriUkuranMaksMb() * 1024;
        $data = $request->validate([
            'jenis_karya' => ['required', 'string', 'max:40'],
            'judul' => ['required', 'string', 'max:300'],
            'abstrak' => ['nullable', 'string'],
            'kata_kunci' => ['nullable', 'string', 'max:500'],
            'bahasa' => ['nullable', 'string', 'max:10'],
            'tahun_terbit' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'akses' => ['nullable', 'in:internal,publik'],
            'embargo_sampai' => ['nullable', 'date'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:'.$ukuranMaks],
            'link_url' => ['nullable', 'string', 'max:2000'],
        ]);

        $karya->fill([
            'jenis_karya' => $data['jenis_karya'],
            'judul' => $data['judul'],
            'abstrak' => $data['abstrak'] ?? null,
            'kata_kunci' => $data['kata_kunci'] ?? null,
            'bahasa' => $data['bahasa'] ?? $karya->bahasa,
            'tahun_terbit' => $data['tahun_terbit'] ?? null,
            'prodi_id' => $data['prodi_id'] ?? $karya->prodi_id,
            'akses' => $data['akses'] ?? $karya->akses,
            'embargo_sampai' => $data['embargo_sampai'] ?? null,
        ]);

        if ($request->hasFile('file')) {
            if ($karya->file_path) {
                app(UnggahanService::class)->hapusLokal($karya->file_path);
            }
            $hasil = $this->service->simpanBerkas($request->file('file'), (int) now()->format('Y'));
            $karya->file_penyimpanan = $hasil['penyimpanan'] ?? $hasil['driver'] ?? null;
            $karya->file_path = $hasil['path'] ?? null;
            $karya->file_drive_id = $hasil['file_id'] ?? $hasil['drive_id'] ?? null;
            $karya->file_nama = $hasil['nama'] ?? $request->file('file')->getClientOriginalName();
            $karya->file_mime = $hasil['mime'] ?? $request->file('file')->getMimeType();
            $karya->file_ukuran = $request->file('file')->getSize();
            $karya->sumber_file = 'unggah';
        }

        if (! empty($data['link_url'])) {
            $klasifikasi = $this->service->klasifikasiLink($data['link_url']);
            if (! $klasifikasi['valid']) {
                return back()->withErrors(['link_url' => $klasifikasi['pesan']])->withInput();
            }
            $karya->link_url = $data['link_url'];
            $karya->link_jenis = $klasifikasi['jenis'];
            $karya->link_file_id = $klasifikasi['file_id'];
            $karya->sumber_file = 'link';
        }

        $karya->status = 'menunggu_verifikasi';
        $karya->catatan_verifikasi = null;
        $karya->save();

        app(AuditLogService::class)->catat('pengajuan_ulang_repositori', RepositoriKarya::class, $karya->id, null, ['status' => 'menunggu_verifikasi']);

        return redirect()->route('repositori.show', $karya)->with('sukses', 'Karya diperbarui dan diajukan ulang.');
    }

    public function destroy(Request $request, RepositoriKarya $karya): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehKelola($pengguna, $karya), 403);
        abort_unless(in_array($karya->status, ['draft', 'ditolak'], true), 403);

        if ($karya->file_path) {
            app(UnggahanService::class)->hapusLokal($karya->file_path);
        }
        $karya->delete();

        return redirect()->route('repositori.index')->with('sukses', 'Karya dihapus.');
    }

    public function viewer(Request $request, RepositoriKarya $karya): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehLihat($pengguna, $karya), 403);
        abort_unless($this->aksesDiizinkan($pengguna, $karya), 403);

        return view('repositori.viewer', ['karya' => $karya]);
    }

    public function stream(Request $request, RepositoriKarya $karya)
    {
        $pengguna = $request->user();
        abort_unless($this->bolehLihat($pengguna, $karya), 403);
        abort_unless($this->aksesDiizinkan($pengguna, $karya), 403);
        abort_unless($karya->sumber_file === 'unggah', 404);

        $karya->increment('jumlah_dilihat');

        return $this->service->streamLokal($karya);
    }

    public function download(Request $request, RepositoriKarya $karya)
    {
        $pengguna = $request->user();
        abort_unless($this->bolehLihat($pengguna, $karya), 403);
        abort_unless($this->aksesDiizinkan($pengguna, $karya), 403);

        $karya->increment('jumlah_unduhan');

        if ($karya->sumber_file === 'unggah') {
            if ($karya->file_drive_id) {
                $konten = app(UnggahanService::class)->unduhDariDrive($karya->file_drive_id);
                abort_if($konten === null, 404);

                return response($konten, 200, [
                    'Content-Type' => $karya->file_mime ?: 'application/octet-stream',
                    'Content-Disposition' => 'attachment; filename="'.$karya->file_nama.'"',
                ]);
            }
            if ($karya->file_path) {
                return Storage::disk('unggahan')->download($karya->file_path, $karya->file_nama);
            }
        }

        if ($karya->link_url) {
            return redirect()->away($karya->link_url);
        }

        abort(404);
    }

    public function verifikasi(Request $request, RepositoriKarya $karya): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehVerifikasi($pengguna, $karya), 403);

        $data = $request->validate([
            'aksi' => ['required', 'in:terbit,tolak'],
            'catatan_verifikasi' => ['nullable', 'string'],
        ]);

        if ($data['aksi'] === 'terbit') {
            $karya->status = 'terbit';
            $karya->diverifikasi_oleh_id = $pengguna->id;
            $karya->diverifikasi_at = now();
            $karya->catatan_verifikasi = $data['catatan_verifikasi'] ?? null;
            app(AuditLogService::class)->catat('verifikasi_repositori', RepositoriKarya::class, $karya->id, null, ['status' => 'terbit']);
        } else {
            $karya->status = 'ditolak';
            $karya->diverifikasi_oleh_id = $pengguna->id;
            $karya->diverifikasi_at = now();
            $karya->catatan_verifikasi = $data['catatan_verifikasi'] ?? 'Ditolak';
            app(AuditLogService::class)->catat('penolakan_repositori', RepositoriKarya::class, $karya->id, null, ['status' => 'ditolak']);
        }

        $karya->save();

        return back()->with('sukses', 'Status karya diperbarui.');
    }

    public function ujiAkses(Request $request, RepositoriKarya $karya): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehVerifikasi($pengguna, $karya), 403);

        $hasil = $this->service->ujiAksesLink($karya);

        return back()->with($hasil['ok'] ? 'sukses' : 'galat', $hasil['pesan']);
    }

    public function arsip(Request $request, RepositoriKarya $karya): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna?->isAdminAkademik() || $pengguna?->hasRole('super_admin'), 403);
        abort_unless($karya->status === 'terbit', 403);

        $karya->status = 'diarsipkan';
        $karya->save();

        app(AuditLogService::class)->catat('arsip_repositori', RepositoriKarya::class, $karya->id, null, ['status' => 'diarsipkan']);

        return back()->with('sukses', 'Karya diarsipkan.');
    }

    public function admin(Request $request): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna?->isAdminAkademik() || $pengguna?->isOperatorProdi() || $pengguna?->hasRole('super_admin'), 403);

        $query = $this->filterQuery($request);
        $karya = $query->latest()->paginate(20)->withQueryString();

        return view('repositori.admin', [
            'karya' => $karya,
            'prodiList' => Prodi::orderBy('nama')->get(),
            'filter' => $request->only(['q', 'prodi_id', 'jenis_karya', 'tahun', 'kata_kunci']),
            'statistik' => $this->statistik(),
        ]);
    }

    public function exportCsv(Request $request)
    {
        $pengguna = $request->user();
        abort_unless($pengguna?->isAdminAkademik() || $pengguna?->isOperatorProdi() || $pengguna?->hasRole('super_admin'), 403);

        $data = $this->filterQuery($request)->latest()->get();

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Judul', 'Jenis', 'Mahasiswa', 'Prodi', 'Status', 'Akses', 'Dilihat', 'Diunduh'], ';');
            foreach ($data as $item) {
                fputcsv($handle, [
                    $item->id,
                    $item->judul,
                    $item->jenis_karya,
                    $item->mahasiswa?->nama,
                    $item->prodi?->nama,
                    $item->status,
                    $item->akses,
                    $item->jumlah_dilihat,
                    $item->jumlah_unduhan,
                ], ';');
            }
            fclose($handle);
        }, 'repositori-ta.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportXlsx(Request $request, ExcelService $excel)
    {
        $pengguna = $request->user();
        abort_unless($pengguna?->isAdminAkademik() || $pengguna?->isOperatorProdi() || $pengguna?->hasRole('super_admin'), 403);

        $data = $this->filterQuery($request)->latest()->get();
        $baris = [];
        foreach ($data as $item) {
            $baris[] = [
                $item->id,
                $item->judul,
                $item->jenis_karya,
                $item->mahasiswa?->nama,
                $item->prodi?->nama,
                $item->status,
                $item->akses,
                $item->jumlah_dilihat,
                $item->jumlah_unduhan,
            ];
        }

        return $excel->ekspor('repositori-ta.xlsx', 'Repositori TA', ['ID', 'Judul', 'Jenis', 'Mahasiswa', 'Prodi', 'Status', 'Akses', 'Dilihat', 'Diunduh'], $baris, [8, 40, 18, 24, 24, 16, 12, 10, 10]);
    }

    public function publikIndex(Request $request): View
    {
        $query = RepositoriKarya::query()
            ->where('status', 'terbit')
            ->where('akses', 'publik')
            ->where(function ($q) {
                $q->whereNull('embargo_sampai')->orWhere('embargo_sampai', '<=', now()->toDateString());
            });

        $query = $this->terapkanFilter($query, $request);

        $karya = $query->latest()->paginate(15)->withQueryString();

        return view('repositori.publik.index', [
            'karya' => $karya,
            'prodiList' => Prodi::orderBy('nama')->get(),
            'filter' => $request->only(['q', 'prodi_id', 'jenis_karya', 'tahun', 'kata_kunci']),
        ]);
    }

    public function publikShow(Request $request, RepositoriKarya $karya): View
    {
        abort_unless($karya->status === 'terbit' && $karya->akses === 'publik', 404);

        if (! $karya->sedangEmbargo()) {
            $karya->increment('jumlah_dilihat');
        }

        return view('repositori.publik.show', ['karya' => $karya->fresh()]);
    }

    public function verifikasiToken(Request $request, string $token): View
    {
        $karya = RepositoriKarya::where('token_verifikasi', $token)->firstOrFail();

        return view('repositori.verifikasi', ['karya' => $karya]);
    }

    public function pengaturan(Request $request): RedirectResponse
    {
        // placeholder for settings already in PengaturanSistem
        return back();
    }

    private function filterQuery(Request $request)
    {
        $query = RepositoriKarya::query()->with(['mahasiswa', 'prodi', 'pembimbing1', 'pembimbing2']);

        return $this->terapkanFilter($query, $request);
    }

    private function terapkanFilter($query, Request $request)
    {
        if ($request->filled('q')) {
            $q = $request->string('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', '%'.$q.'%')
                    ->orWhere('abstrak', 'like', '%'.$q.'%')
                    ->orWhere('kata_kunci', 'like', '%'.$q.'%')
                    ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama', 'like', '%'.$q.'%'))
                    ->orWhereHas('pembimbing1', fn ($d) => $d->where('nama', 'like', '%'.$q.'%'));
            });
        }

        if ($request->filled('prodi_id')) {
            $query->where('prodi_id', (int) $request->input('prodi_id'));
        }

        if ($request->filled('jenis_karya')) {
            $query->where('jenis_karya', $request->input('jenis_karya'));
        }

        if ($request->filled('tahun')) {
            $query->where('tahun_terbit', (int) $request->input('tahun'));
        }

        if ($request->filled('kata_kunci')) {
            $query->where('kata_kunci', 'like', '%'.$request->input('kata_kunci').'%');
        }

        return $query;
    }

    private function bolehLihat(?User $pengguna, RepositoriKarya $karya): bool
    {
        if ($karya->status === 'terbit') {
            return true;
        }

        if ($pengguna === null) {
            return false;
        }

        if ($pengguna->isAdminAkademik() || $pengguna->isOperatorProdi() || $pengguna->hasRole('super_admin')) {
            return true;
        }

        if ($pengguna->isDosen() && ($karya->pembimbing1_id === $pengguna->dosen_id || $karya->pembimbing2_id === $pengguna->dosen_id)) {
            return true;
        }

        return $pengguna->id === $karya->diunggah_oleh_id;
    }

    private function aksesDiizinkan(?User $pengguna, RepositoriKarya $karya): bool
    {
        if ($karya->status !== 'terbit') {
            return $this->bolehLihat($pengguna, $karya);
        }

        if ($karya->akses === 'publik' && ! $karya->sedangEmbargo()) {
            return true;
        }

        return $pengguna !== null;
    }

    private function bolehKelola(?User $pengguna, RepositoriKarya $karya): bool
    {
        if ($pengguna === null) {
            return false;
        }
        if ($pengguna->isAdminAkademik() || $pengguna->hasRole('super_admin')) {
            return true;
        }

        return $pengguna->id === $karya->diunggah_oleh_id;
    }

    private function bolehVerifikasi(?User $pengguna, RepositoriKarya $karya): bool
    {
        if ($pengguna === null) {
            return false;
        }
        if ($pengguna->isAdminAkademik() || $pengguna->isOperatorProdi() || $pengguna->hasRole('super_admin')) {
            return true;
        }

        return $pengguna->isDosen() && ($karya->pembimbing1_id === $pengguna->dosen_id || $karya->pembimbing2_id === $pengguna->dosen_id);
    }

    private function statistik(): array
    {
        return [
            'per_prodi' => RepositoriKarya::selectRaw('prodi_id, count(*) as total')->groupBy('prodi_id')->with('prodi')->get(),
            'per_jenis' => RepositoriKarya::selectRaw('jenis_karya, count(*) as total')->groupBy('jenis_karya')->get(),
            'per_tahun' => RepositoriKarya::selectRaw('tahun_terbit, count(*) as total')->groupBy('tahun_terbit')->orderBy('tahun_terbit')->get(),
            'top_dilihat' => RepositoriKarya::where('status', 'terbit')->orderByDesc('jumlah_dilihat')->limit(5)->get(),
            'top_unduh' => RepositoriKarya::where('status', 'terbit')->orderByDesc('jumlah_unduhan')->limit(5)->get(),
            'belum_verifikasi' => RepositoriKarya::where('status', 'menunggu_verifikasi')->count(),
        ];
    }
}
