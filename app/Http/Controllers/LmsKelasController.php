<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Krs;
use App\Models\LmsBaca;
use App\Models\MateriAjar;
use App\Models\PengumumanKelas;
use App\Models\PresensiSesi;
use App\Models\User;
use App\Services\KalenderAkademikService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LmsKelasController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $unread = [];

        if ($pengguna->isMahasiswa()) {
            $mahasiswa = $pengguna->mahasiswa;
            $kelasIds = Krs::query()
                ->where('mahasiswa_id', $mahasiswa?->id)
                ->where('status', 'disetujui')
                ->with('items')
                ->get()
                ->pluck('items.*.kelas_id')
                ->flatten()
                ->unique()
                ->values();

            $kelas = Kelas::with(['mataKuliah', 'dosen', 'tahunAkademik'])
                ->whereIn('id', $kelasIds)
                ->orderBy('id')
                ->get();

            foreach ($kelas as $item) {
                $unread[$item->id] = $this->jumlahBelumDibaca($pengguna, $item);
            }
        } else {
            $kelas = Kelas::untukPengguna($pengguna)
                ->with(['mataKuliah', 'dosen', 'tahunAkademik'])
                ->orderBy('id')
                ->get();
        }

        return view('lms.kelas.index', [
            'kelas' => $kelas,
            'unread' => $unread,
        ]);
    }

    public function show(Request $request, Kelas $kelas): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehLihat($pengguna, $kelas), 403);

        $maxPertemuan = app(KalenderAkademikService::class)->jumlahPertemuan($kelas->tahunAkademik);

        $query = $kelas->materiAjar()
            ->orderBy('pertemuan')
            ->orderBy('urutan')
            ->orderBy('id');

        if ($pengguna->isMahasiswa()) {
            $query->where('status', 'terbit');
        }

        $materi = $query->get()->groupBy('pertemuan');

        $pengumuman = $kelas->pengumumanKelas()
            ->with('penulis')
            ->orderByDesc('created_at')
            ->get();

        $tugasQuery = $kelas->tugas()->orderByDesc('created_at');
        if ($pengguna->isMahasiswa()) {
            $tugasQuery->where('status', 'terbit');
        }
        $tugas = $tugasQuery->get();

        $kuisQuery = $kelas->kuis()->orderByDesc('created_at');
        if ($pengguna->isMahasiswa()) {
            $kuisQuery->where('status', 'terbit');
        }
        $kuis = $kuisQuery->get();

        $forumTopik = $kelas->forumTopik()
            ->with('penulis')
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        $sesiPresensiBuka = PresensiSesi::query()
            ->where('kelas_id', $kelas->id)
            ->where('status', 'buka')
            ->count();

        $bolehUbah = $this->bolehUbah($pengguna, $kelas);

        if ($pengguna->isMahasiswa()) {
            $this->tandaiBaca($pengguna, $materi->flatten(), $pengumuman);
        }

        return view('lms.kelas.show', [
            'kelas' => $kelas,
            'materi' => $materi,
            'pengumuman' => $pengumuman,
            'tugas' => $tugas,
            'kuis' => $kuis,
            'forumTopik' => $forumTopik,
            'sesiPresensiBuka' => $sesiPresensiBuka,
            'bolehUbah' => $bolehUbah,
            'maxPertemuan' => $maxPertemuan,
        ]);
    }

    public function storeMateri(Request $request, Kelas $kelas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $maxPertemuan = app(KalenderAkademikService::class)->jumlahPertemuan($kelas->tahunAkademik);

        $data = $request->validate([
            'pertemuan' => ['required', 'integer', 'min:1', 'max:'.$maxPertemuan],
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,terbit'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'tautan' => ['nullable', 'url', 'max:2048'],
            'file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,doc,docx,jpg,jpeg,png', 'max:10240'],
        ], [], [
            'pertemuan' => 'pertemuan',
            'judul' => 'judul materi',
            'file' => 'lampiran',
            'tautan' => 'tautan',
        ]);

        $fileData = $this->simpanFile($request);

        MateriAjar::create(array_merge([
            'kelas_id' => $kelas->id,
            'pertemuan' => (int) $data['pertemuan'],
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'status' => $data['status'],
            'urutan' => (int) ($data['urutan'] ?? 0),
            'tautan' => $data['tautan'] ?? null,
            'created_by' => $pengguna->id,
        ], $fileData));

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Materi ajar disimpan.');
    }

    public function edit(Request $request, Kelas $kelas, MateriAjar $materi): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($materi->kelas_id === $kelas->id, 404);

        $maxPertemuan = app(KalenderAkademikService::class)->jumlahPertemuan($kelas->tahunAkademik);

        return view('lms.materi.edit', [
            'kelas' => $kelas,
            'materi' => $materi,
            'maxPertemuan' => $maxPertemuan,
        ]);
    }

    public function update(Request $request, Kelas $kelas, MateriAjar $materi): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($materi->kelas_id === $kelas->id, 404);

        $maxPertemuan = app(KalenderAkademikService::class)->jumlahPertemuan($kelas->tahunAkademik);

        $data = $request->validate([
            'pertemuan' => ['required', 'integer', 'min:1', 'max:'.$maxPertemuan],
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,terbit'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'tautan' => ['nullable', 'url', 'max:2048'],
            'file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,doc,docx,jpg,jpeg,png', 'max:10240'],
        ], [], [
            'pertemuan' => 'pertemuan',
            'judul' => 'judul materi',
            'file' => 'lampiran',
            'tautan' => 'tautan',
        ]);

        $update = [
            'pertemuan' => (int) $data['pertemuan'],
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'status' => $data['status'],
            'urutan' => (int) ($data['urutan'] ?? 0),
            'tautan' => $data['tautan'] ?? null,
        ];

        if ($request->hasFile('file')) {
            if ($materi->file_path) {
                app(UnggahanService::class)->hapusLokal($materi->file_path);
            }
            $update = array_merge($update, $this->simpanFile($request));
        }

        $materi->update($update);

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Materi ajar diperbarui.');
    }

    public function destroyMateri(Request $request, Kelas $kelas, MateriAjar $materi): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($materi->kelas_id === $kelas->id, 404);

        if ($materi->file_path) {
            app(UnggahanService::class)->hapusLokal($materi->file_path);
        }

        $materi->delete();

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Materi ajar dihapus.');
    }

    public function toggleMateri(Request $request, Kelas $kelas, MateriAjar $materi): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($materi->kelas_id === $kelas->id, 404);

        $materi->update([
            'status' => $materi->status === 'terbit' ? 'draft' : 'terbit',
        ]);

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Status materi diperbarui.');
    }

    public function storePengumuman(Request $request, Kelas $kelas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'isi' => ['required', 'string'],
        ], [], [
            'judul' => 'judul pengumuman',
            'isi' => 'isi pengumuman',
        ]);

        $kelas->pengumumanKelas()->create([
            'user_id' => $pengguna->id,
            'judul' => $data['judul'],
            'isi' => $data['isi'],
        ]);

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Pengumuman dikirim.');
    }

    public function destroyPengumuman(Request $request, Kelas $kelas, PengumumanKelas $pengumuman): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($pengumuman->kelas_id === $kelas->id, 404);

        if (! ($pengguna->hasRole('super_admin') || $this->bolehUbah($pengguna, $kelas) || $pengumuman->user_id === $pengguna->id)) {
            abort(403);
        }

        $pengumuman->delete();

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Pengumuman dihapus.');
    }

    public function unduh(MateriAjar $materi): Response
    {
        $kelas = $materi->kelas;
        $pengguna = auth()->user();
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);

        if ($materi->file_drive_id) {
            $konten = app(UnggahanService::class)->unduhDariDrive($materi->file_drive_id);
            abort_if($konten === null, 404, 'Berkas tidak ditemukan.');

            return response($konten, 200, [
                'Content-Type' => $materi->file_mime ?: 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="'.$this->namaFile($materi).'"',
            ]);
        }

        if ($materi->file_path && Storage::disk('unggahan')->exists($materi->file_path)) {
            return Storage::disk('unggahan')->download($materi->file_path, $this->namaFile($materi));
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

    private function simpanFile(Request $request): array
    {
        $file = $request->file('file');
        if (! $file) {
            return [];
        }

        $hasil = app(UnggahanService::class)->simpan($file, 'lms/materi', now()->year);

        return [
            'file_penyimpanan' => $hasil['penyimpanan'] ?? $hasil['driver'] ?? null,
            'file_path' => $hasil['path'] ?? null,
            'file_drive_id' => $hasil['drive_id'] ?? $hasil['file_id'] ?? null,
            'file_nama' => $hasil['nama'] ?? $file->getClientOriginalName(),
            'file_mime' => $hasil['mime'] ?? $file->getMimeType(),
            'file_ukuran' => $file->getSize(),
        ];
    }

    private function tandaiBaca(User $pengguna, Collection $materi, Collection $pengumuman): void
    {
        foreach ($materi as $item) {
            LmsBaca::firstOrCreate(
                ['user_id' => $pengguna->id, 'jenis' => 'materi', 'item_id' => $item->id],
                ['read_at' => now()]
            );
        }

        foreach ($pengumuman as $item) {
            LmsBaca::firstOrCreate(
                ['user_id' => $pengguna->id, 'jenis' => 'pengumuman', 'item_id' => $item->id],
                ['read_at' => now()]
            );
        }
    }

    private function jumlahBelumDibaca(User $pengguna, Kelas $kelas): int
    {
        $materiIds = MateriAjar::query()
            ->where('kelas_id', $kelas->id)
            ->where('status', 'terbit')
            ->pluck('id');

        $bacaMateri = LmsBaca::query()
            ->where('user_id', $pengguna->id)
            ->where('jenis', 'materi')
            ->whereIn('item_id', $materiIds)
            ->count();

        $pengumumanIds = PengumumanKelas::query()
            ->where('kelas_id', $kelas->id)
            ->pluck('id');

        $bacaPengumuman = LmsBaca::query()
            ->where('user_id', $pengguna->id)
            ->where('jenis', 'pengumuman')
            ->whereIn('item_id', $pengumumanIds)
            ->count();

        return max(0, $materiIds->count() - $bacaMateri) + max(0, $pengumumanIds->count() - $bacaPengumuman);
    }

    private function namaFile(MateriAjar $materi): string
    {
        return $materi->file_nama ?: ('materi-'.$materi->id);
    }
}
