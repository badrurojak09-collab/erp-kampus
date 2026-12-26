<?php

namespace App\Http\Controllers;

use App\Models\ForumBalasan;
use App\Models\ForumTopik;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\LmsBaca;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ExcelService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LmsForumController extends Controller
{
    public function index(Request $request, Kelas $kelas): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehLihat($pengguna, $kelas), 403);

        $bolehUbah = $this->bolehUbah($pengguna, $kelas);

        $topik = ForumTopik::query()
            ->where('kelas_id', $kelas->id)
            ->with(['penulis', 'balasan'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        $mahasiswaBelumBalas = collect();
        $ringkasan = null;

        if ($bolehUbah) {
            $mahasiswa = $kelas->mahasiswaTerdaftar();
            $userIdBalas = ForumBalasan::query()
                ->whereHas('topik', fn ($q) => $q->where('kelas_id', $kelas->id))
                ->pluck('user_id')
                ->unique();

            $mahasiswaBelumBalas = $mahasiswa->filter(function ($mhs) use ($userIdBalas) {
                $user = User::query()->where('mahasiswa_id', $mhs->id)->first();

                return $user === null || ! $userIdBalas->contains($user->id);
            })->values();

            $ringkasan = [
                'jumlah_topik' => $topik->count(),
                'jumlah_balasan' => $topik->sum(fn ($t) => $t->balasan->count()),
                'belum_balas' => $mahasiswaBelumBalas->count(),
            ];
        }

        return view('lms.forum.index', [
            'kelas' => $kelas,
            'topik' => $topik,
            'bolehUbah' => $bolehUbah,
            'bolehBuat' => $this->bolehBuat($pengguna, $kelas),
            'ringkasan' => $ringkasan,
            'mahasiswaBelumBalas' => $mahasiswaBelumBalas,
        ]);
    }

    public function storeTopik(Request $request, Kelas $kelas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehBuat($pengguna, $kelas), 403);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'isi' => ['required', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ], [], [
            'judul' => 'judul topik',
            'isi' => 'isi topik',
            'file' => 'lampiran',
        ]);

        $fileData = $this->simpanFile($request);

        $topik = ForumTopik::create(array_merge([
            'kelas_id' => $kelas->id,
            'user_id' => $pengguna->id,
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'status' => 'buka',
            'is_pinned' => false,
        ], $fileData));

        return redirect()->route('lms.forum.show', $topik)->with('sukses', 'Topik dibuat.');
    }

    public function show(Request $request, ForumTopik $topik): View
    {
        $pengguna = $request->user();
        $kelas = $topik->kelas;
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);

        $bolehUbah = $this->bolehUbah($pengguna, $kelas);

        // Tandai dibaca.
        LmsBaca::updateOrCreate(
            ['user_id' => $pengguna->id, 'jenis' => 'forum_topik', 'item_id' => $topik->id],
            ['read_at' => now()]
        );

        $topik->load(['penulis', 'balasan.penulis']);

        return view('lms.forum.show', [
            'kelas' => $kelas,
            'topik' => $topik,
            'bolehUbah' => $bolehUbah,
            'bolehBuat' => $this->bolehBuat($pengguna, $kelas),
        ]);
    }

    public function storeBalasan(Request $request, ForumTopik $topik): RedirectResponse
    {
        $pengguna = $request->user();
        $kelas = $topik->kelas;
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);
        abort_unless($this->bolehBuat($pengguna, $kelas), 403);

        if (! $topik->terbuka()) {
            return redirect()->route('lms.forum.show', $topik)->with('gagal', 'Topik sudah ditutup; balasan tidak diterima.');
        }

        $data = $request->validate([
            'isi' => ['required', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ], [], [
            'isi' => 'isi balasan',
            'file' => 'lampiran',
        ]);

        $fileData = $this->simpanFile($request);

        ForumBalasan::create(array_merge([
            'topik_id' => $topik->id,
            'user_id' => $pengguna->id,
            'isi' => $data['isi'],
        ], $fileData));

        return redirect()->route('lms.forum.show', $topik)->with('sukses', 'Balasan dikirim.');
    }

    public function updateBalasan(Request $request, ForumBalasan $balasan): RedirectResponse
    {
        $pengguna = $request->user();
        $topik = $balasan->topik;
        $kelas = $topik?->kelas;
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);

        abort_unless($balasan->user_id === $pengguna->id, 403);
        abort_unless($topik && $topik->terbuka(), 403);

        $data = $request->validate([
            'isi' => ['required', 'string'],
        ], [], [
            'isi' => 'isi balasan',
        ]);

        $balasan->update(['isi' => $data['isi']]);

        return redirect()->route('lms.forum.show', $topik)->with('sukses', 'Balasan diperbarui.');
    }

    public function destroyBalasan(Request $request, ForumBalasan $balasan): RedirectResponse
    {
        $pengguna = $request->user();
        $topik = $balasan->topik;
        $kelas = $topik?->kelas;
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);

        $bolehUbah = $this->bolehUbah($pengguna, $kelas);
        $pemilik = $balasan->user_id === $pengguna->id;

        if (! $bolehUbah && ! $pemilik) {
            abort(403);
        }

        if ($pemilik && ! $bolehUbah && $topik && ! $topik->terbuka()) {
            abort(403);
        }

        if ($bolehUbah && ! $pemilik) {
            app(AuditLogService::class)->catat(
                'hapus_balasan_forum',
                ForumBalasan::class,
                $balasan->id,
                ['isi' => $balasan->isi, 'user_id' => $balasan->user_id],
                null
            );
        }

        if ($balasan->file_path) {
            app(UnggahanService::class)->hapusLokal($balasan->file_path);
        }

        $balasan->delete();

        return redirect()->route('lms.forum.show', $topik)->with('sukses', 'Balasan dihapus.');
    }

    public function toggleTopik(Request $request, ForumTopik $topik): RedirectResponse
    {
        $pengguna = $request->user();
        $kelas = $topik->kelas;
        abort_unless($kelas && $this->bolehUbah($pengguna, $kelas), 403);

        $topik->update([
            'status' => $topik->status === 'tutup' ? 'buka' : 'tutup',
        ]);

        return redirect()->route('lms.forum.show', $topik)->with('sukses', 'Status topik diperbarui.');
    }

    public function pinTopik(Request $request, ForumTopik $topik): RedirectResponse
    {
        $pengguna = $request->user();
        $kelas = $topik->kelas;
        abort_unless($kelas && $this->bolehUbah($pengguna, $kelas), 403);

        $topik->update(['is_pinned' => ! $topik->is_pinned]);

        return redirect()->route('lms.forum.index', $kelas)->with('sukses', 'Pin topik diperbarui.');
    }

    public function destroyTopik(Request $request, Kelas $kelas, ForumTopik $topik): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($topik->kelas_id === $kelas->id, 404);

        if ($topik->file_path) {
            app(UnggahanService::class)->hapusLokal($topik->file_path);
        }

        foreach ($topik->balasan as $balasan) {
            if ($balasan->file_path) {
                app(UnggahanService::class)->hapusLokal($balasan->file_path);
            }
        }

        $topik->delete();

        return redirect()->route('lms.forum.index', $kelas)->with('sukses', 'Topik dihapus.');
    }

    public function rekapCsv(Request $request, Kelas $kelas): Response
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $topik = ForumTopik::query()
            ->where('kelas_id', $kelas->id)
            ->withCount('balasan')
            ->with('penulis')
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        return response()->streamDownload(function () use ($topik) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Judul', 'Penulis', 'Status', 'Pin', 'Jumlah Balasan', 'Dibuat'], ';');

            foreach ($topik as $item) {
                fputcsv($handle, [
                    $item->judul,
                    $item->penulis?->name,
                    $item->status,
                    $item->is_pinned ? 'Ya' : 'Tidak',
                    $item->balasan_count,
                    $item->created_at?->format('Y-m-d H:i'),
                ], ';');
            }

            fclose($handle);
        }, 'rekap-forum-'.$kelas->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function rekapXlsx(Request $request, Kelas $kelas, ExcelService $excel): Response
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $topik = ForumTopik::query()
            ->where('kelas_id', $kelas->id)
            ->withCount('balasan')
            ->with('penulis')
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        $baris = $topik->map(fn ($item) => [
            $item->judul,
            $item->penulis?->name,
            $item->status,
            $item->is_pinned ? 'Ya' : 'Tidak',
            $item->balasan_count,
            $item->created_at?->format('Y-m-d H:i'),
        ])->all();

        return $excel->ekspor(
            'rekap-forum-'.$kelas->id.'.xlsx',
            'Rekap Forum',
            ['Judul', 'Penulis', 'Status', 'Pin', 'Jumlah Balasan', 'Dibuat'],
            $baris,
            [30, 24, 12, 8, 16, 18],
        );
    }

    public function unduhTopik(ForumTopik $topik): Response
    {
        $kelas = $topik->kelas;
        $pengguna = auth()->user();
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);
        abort_unless($topik->punyaFile(), 404);

        if ($topik->file_drive_id) {
            $konten = app(UnggahanService::class)->unduhDariDrive($topik->file_drive_id);
            abort_if($konten === null, 404, 'Berkas tidak ditemukan.');

            return response($konten, 200, [
                'Content-Type' => $topik->file_mime ?: 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="'.$this->namaFileTopik($topik).'"',
            ]);
        }

        if ($topik->file_path && Storage::disk('unggahan')->exists($topik->file_path)) {
            return Storage::disk('unggahan')->download($topik->file_path, $this->namaFileTopik($topik));
        }

        abort(404, 'Berkas tidak ditemukan.');
    }

    public function unduhBalasan(ForumBalasan $balasan): Response
    {
        $topik = $balasan->topik;
        $kelas = $topik?->kelas;
        $pengguna = auth()->user();
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);
        abort_unless($balasan->punyaFile(), 404);

        if ($balasan->file_drive_id) {
            $konten = app(UnggahanService::class)->unduhDariDrive($balasan->file_drive_id);
            abort_if($konten === null, 404, 'Berkas tidak ditemukan.');

            return response($konten, 200, [
                'Content-Type' => $balasan->file_mime ?: 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="'.$this->namaFileBalasan($balasan).'"',
            ]);
        }

        if ($balasan->file_path && Storage::disk('unggahan')->exists($balasan->file_path)) {
            return Storage::disk('unggahan')->download($balasan->file_path, $this->namaFileBalasan($balasan));
        }

        abort(404, 'Berkas tidak ditemukan.');
    }

    private function bolehLihat(?User $pengguna, Kelas $kelas): bool
    {
        if ($pengguna === null) {
            return false;
        }

        if ($pengguna->hasRole('super_admin') || $pengguna->isAdminAkademik()) {
            return true;
        }

        if ($pengguna->isOperatorProdi()) {
            return $pengguna->bolehAksesProdi($kelas->mataKuliah?->prodi_id);
        }

        if ($pengguna->isDosen()) {
            return $pengguna->dosen_id === $kelas->dosen_id;
        }

        if ($pengguna->isMahasiswa()) {
            $mahasiswaId = $pengguna->mahasiswa?->id;
            if ($mahasiswaId === null) {
                return false;
            }

            return Krs::query()
                ->where('mahasiswa_id', $mahasiswaId)
                ->where('status', 'disetujui')
                ->whereHas('items', fn ($query) => $query->where('kelas_id', $kelas->id))
                ->exists();
        }

        return false;
    }

    private function bolehUbah(?User $pengguna, Kelas $kelas): bool
    {
        if ($pengguna === null) {
            return false;
        }

        if ($pengguna->hasRole('super_admin')) {
            return true;
        }

        return $pengguna->isDosen() && $pengguna->dosen_id === $kelas->dosen_id;
    }

    private function bolehBuat(?User $pengguna, Kelas $kelas): bool
    {
        if ($pengguna === null) {
            return false;
        }

        if ($this->bolehUbah($pengguna, $kelas)) {
            return true;
        }

        return $pengguna->isMahasiswa() && $this->bolehLihat($pengguna, $kelas);
    }

    private function simpanFile(Request $request): array
    {
        $file = $request->file('file');
        if (! $file) {
            return [];
        }

        $hasil = app(UnggahanService::class)->simpan($file, 'lms/forum', now()->year);

        return [
            'file_penyimpanan' => $hasil['penyimpanan'] ?? $hasil['driver'] ?? null,
            'file_path' => $hasil['path'] ?? null,
            'file_drive_id' => $hasil['drive_id'] ?? $hasil['file_id'] ?? null,
            'file_nama' => $hasil['nama'] ?? $file->getClientOriginalName(),
            'file_mime' => $hasil['mime'] ?? $file->getMimeType(),
            'file_ukuran' => $file->getSize(),
        ];
    }

    private function namaFileTopik(ForumTopik $topik): string
    {
        return $topik->file_nama ?: ('topik-'.$topik->id);
    }

    private function namaFileBalasan(ForumBalasan $balasan): string
    {
        return $balasan->file_nama ?: ('balasan-'.$balasan->id);
    }
}
