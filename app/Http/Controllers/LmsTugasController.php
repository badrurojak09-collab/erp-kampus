<?php

namespace App\Http\Controllers;

use App\Models\CekKemiripan;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\PengaturanSistem;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ExcelService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LmsTugasController extends Controller
{
    public function show(Request $request, Kelas $kelas, Tugas $tugas): View
    {
        $pengguna = $request->user();
        abort_unless($tugas->kelas_id === $kelas->id, 404);
        abort_unless($this->bolehLihat($pengguna, $kelas), 403);

        $bolehUbah = $this->bolehUbah($pengguna, $kelas);

        $pengumpulanSaya = null;
        if ($pengguna->isMahasiswa()) {
            $mahasiswaId = $pengguna->mahasiswa?->id;
            $pengumpulanSaya = $mahasiswaId
                ? PengumpulanTugas::query()
                    ->where('tugas_id', $tugas->id)
                    ->where('mahasiswa_id', $mahasiswaId)
                    ->first()
                : null;
        }

        $daftarPengumpulan = collect();
        if ($bolehUbah) {
            $daftarPengumpulan = $tugas->pengumpulan()
                ->with(['mahasiswa', 'penilai'])
                ->orderByDesc('submitted_at')
                ->get();
        }

        $cekMap = [];
        foreach ($daftarPengumpulan as $pengumpulan) {
            $cekMap[$pengumpulan->id] = CekKemiripan::query()
                ->where('jenis_dokumen', 'tugas')
                ->where('dokumen_id', $pengumpulan->id)
                ->latest()
                ->first();
        }

        $cekSaya = null;
        if ($pengguna->isMahasiswa() && $pengumpulanSaya) {
            $cekSaya = CekKemiripan::query()
                ->where('jenis_dokumen', 'tugas')
                ->where('dokumen_id', $pengumpulanSaya->id)
                ->latest()
                ->first();
        }

        return view('lms.tugas.show', [
            'kelas' => $kelas,
            'tugas' => $tugas,
            'bolehUbah' => $bolehUbah,
            'pengumpulanSaya' => $pengumpulanSaya,
            'daftarPengumpulan' => $daftarPengumpulan,
            'mahasiswaKelas' => $bolehUbah ? $kelas->mahasiswaTerdaftar() : collect(),
            'cekMap' => $cekMap,
            'cekSaya' => $cekSaya,
        ]);
    }

    public function store(Request $request, Kelas $kelas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $data = $this->validasiTugas($request);

        $fileData = $this->simpanFile($request);

        Tugas::create(array_merge([
            'kelas_id' => $kelas->id,
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'tenggat_at' => $data['tenggat_at'] ?? null,
            'nilai_maksimal' => (int) ($data['nilai_maksimal'] ?? 100),
            'status' => $data['status'],
            'created_by' => $pengguna->id,
        ], $fileData));

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Tugas disimpan.');
    }

    public function edit(Request $request, Kelas $kelas, Tugas $tugas): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($tugas->kelas_id === $kelas->id, 404);

        return view('lms.tugas.edit', [
            'kelas' => $kelas,
            'tugas' => $tugas,
        ]);
    }

    public function update(Request $request, Kelas $kelas, Tugas $tugas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($tugas->kelas_id === $kelas->id, 404);

        $data = $this->validasiTugas($request);

        $update = [
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'tenggat_at' => $data['tenggat_at'] ?? null,
            'nilai_maksimal' => (int) ($data['nilai_maksimal'] ?? 100),
            'status' => $data['status'],
        ];

        if ($request->hasFile('file')) {
            if ($tugas->file_path) {
                app(UnggahanService::class)->hapusLokal($tugas->file_path);
            }
            $update = array_merge($update, $this->simpanFile($request));
        }

        $tugas->update($update);

        return redirect()->route('lms.tugas.show', [$kelas, $tugas])->with('sukses', 'Tugas diperbarui.');
    }

    public function destroy(Request $request, Kelas $kelas, Tugas $tugas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($tugas->kelas_id === $kelas->id, 404);

        if ($tugas->file_path) {
            app(UnggahanService::class)->hapusLokal($tugas->file_path);
        }

        $tugas->delete();

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Tugas dihapus.');
    }

    public function toggle(Request $request, Kelas $kelas, Tugas $tugas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($tugas->kelas_id === $kelas->id, 404);

        $tugas->update([
            'status' => $tugas->status === 'terbit' ? 'draft' : 'terbit',
        ]);

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Status tugas diperbarui.');
    }

    public function kumpul(Request $request, Tugas $tugas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna->isMahasiswa(), 403);

        $kelas = $tugas->kelas;
        abort_unless($tugas->status === 'terbit', 403);
        abort_unless($this->bolehLihat($pengguna, $kelas), 403);

        $mahasiswaId = $pengguna->mahasiswa?->id;
        abort_if($mahasiswaId === null, 403);

        $data = $request->validate([
            'catatan' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ], [], [
            'catatan' => 'catatan',
            'file' => 'lampiran jawaban',
        ]);

        $terlambat = $tugas->terlambatUntuk();
        $waktuKirim = now();

        $pengumpulan = PengumpulanTugas::query()
            ->where('tugas_id', $tugas->id)
            ->where('mahasiswa_id', $mahasiswaId)
            ->first();

        $fileData = [];
        if ($request->hasFile('file')) {
            if ($pengumpulan?->file_path) {
                app(UnggahanService::class)->hapusLokal($pengumpulan->file_path);
            }
            $fileData = $this->simpanFile($request);
        }

        $atribut = array_merge([
            'catatan' => $data['catatan'] ?? null,
            'submitted_at' => $waktuKirim,
            'terlambat' => $terlambat,
        ], $fileData);

        if ($pengumpulan) {
            $pengumpulan->update($atribut);
        } else {
            $pengumpulan = PengumpulanTugas::create(array_merge([
                'tugas_id' => $tugas->id,
                'mahasiswa_id' => $mahasiswaId,
            ], $atribut));
        }

        $pesan = $terlambat ? 'Pengumpulan dikirim (terlambat).' : 'Pengumpulan dikirim.';

        return redirect()->route('lms.tugas.show', [$kelas, $tugas])->with('sukses', $pesan);
    }

    public function nilai(Request $request, Kelas $kelas, Tugas $tugas, PengumpulanTugas $pengumpulan, AuditLogService $audit): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($tugas->kelas_id === $kelas->id, 404);
        abort_unless($pengumpulan->tugas_id === $tugas->id, 404);

        $data = $request->validate([
            'nilai' => ['required', 'integer', 'min:0', 'max:'.$tugas->nilai_maksimal],
            'umpan_balik' => ['nullable', 'string'],
        ], [], [
            'nilai' => 'nilai',
            'umpan_balik' => 'umpan balik',
        ]);

        $lama = [
            'nilai' => $pengumpulan->nilai,
            'umpan_balik' => $pengumpulan->umpan_balik,
        ];

        $pengumpulan->update([
            'nilai' => (int) $data['nilai'],
            'umpan_balik' => $data['umpan_balik'] ?? null,
            'dinilai_at' => now(),
            'dinilai_oleh_id' => $pengguna->id,
        ]);

        $baru = [
            'nilai' => $pengumpulan->nilai,
            'umpan_balik' => $pengumpulan->umpan_balik,
        ];

        $audit->catat('Ubah nilai tugas', PengumpulanTugas::class, $pengumpulan->id, $lama, $baru);

        return redirect()->route('lms.tugas.show', [$kelas, $tugas])->with('sukses', 'Nilai disimpan.');
    }

    public function rekap(Request $request, Kelas $kelas, Tugas $tugas): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($tugas->kelas_id === $kelas->id, 404);

        $pengumpulanMap = $tugas->pengumpulan()->get()->keyBy('mahasiswa_id');
        $mahasiswa = $kelas->mahasiswaTerdaftar();

        $cekMap = $this->cekTerbaruMap($pengumpulanMap->keys()->all());

        $ambang = PengaturanSistem::ambangKemiripanTugas();

        $baris = $mahasiswa->map(function ($mhs) use ($pengumpulanMap, $cekMap, $ambang) {
            $p = $pengumpulanMap->get($mhs->id);
            $cek = $p ? ($cekMap[$p->id] ?? null) : null;

            return [
                'mahasiswa' => $mhs,
                'pengumpulan' => $p,
                'status' => $this->labelStatus($p),
                'cek' => $cek,
                'kemiripan' => $this->labelKemiripan($cek),
                'perluDicek' => $this->perluDicek($cek, $ambang),
            ];
        });

        if ($request->query('filter') === 'perlu_dicek') {
            $baris = $baris->filter(fn ($row) => $row['perluDicek'])->values();
        }

        return view('lms.tugas.rekap', [
            'kelas' => $kelas,
            'tugas' => $tugas,
            'baris' => $baris,
            'filter' => $request->query('filter'),
            'ambang' => $ambang,
        ]);
    }

    public function rekapCsv(Request $request, Kelas $kelas, Tugas $tugas): StreamedResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($tugas->kelas_id === $kelas->id, 404);

        $pengumpulanMap = $tugas->pengumpulan()->get()->keyBy('mahasiswa_id');
        $mahasiswa = $kelas->mahasiswaTerdaftar();
        $cekMap = $this->cekTerbaruMap($pengumpulanMap->keys()->all());

        $namaBerkas = 'rekap-tugas-'.$tugas->id.'.csv';
        $header = ['NIM', 'Nama', 'Status', 'Nilai', 'Terlambat', 'Waktu Kirim', 'Kemiripan'];

        return response()->streamDownload(function () use ($mahasiswa, $pengumpulanMap, $cekMap, $header) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $header, ';');

            foreach ($mahasiswa as $mhs) {
                $p = $pengumpulanMap->get($mhs->id);
                $cek = $p ? ($cekMap[$p->id] ?? null) : null;
                fputcsv($handle, [
                    $mhs->nim,
                    $mhs->nama,
                    $this->labelStatus($p),
                    $p?->nilai,
                    $p?->terlambat ? 'Ya' : 'Tidak',
                    $p?->submitted_at?->format('Y-m-d H:i:s'),
                    $this->labelKemiripan($cek),
                ], ';');
            }

            fclose($handle);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function rekapXlsx(Request $request, Kelas $kelas, Tugas $tugas, ExcelService $excel): BinaryFileResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($tugas->kelas_id === $kelas->id, 404);

        $pengumpulanMap = $tugas->pengumpulan()->get()->keyBy('mahasiswa_id');
        $mahasiswa = $kelas->mahasiswaTerdaftar();
        $cekMap = $this->cekTerbaruMap($pengumpulanMap->keys()->all());

        $baris = [];
        foreach ($mahasiswa as $mhs) {
            $p = $pengumpulanMap->get($mhs->id);
            $cek = $p ? ($cekMap[$p->id] ?? null) : null;
            $baris[] = [
                $mhs->nim,
                $mhs->nama,
                $this->labelStatus($p),
                $p?->nilai,
                $p?->terlambat ? 'Ya' : 'Tidak',
                $p?->submitted_at?->format('Y-m-d H:i:s'),
                $this->labelKemiripan($cek),
            ];
        }

        return $excel->ekspor(
            'rekap-tugas-'.$tugas->id.'.xlsx',
            'Rekap Tugas',
            ['NIM', 'Nama', 'Status', 'Nilai', 'Terlambat', 'Waktu Kirim', 'Kemiripan'],
            $baris,
            [14, 28, 18, 10, 12, 20, 14],
        );
    }

    public function unduhSoal(Tugas $tugas): Response
    {
        $kelas = $tugas->kelas;
        $pengguna = auth()->user();
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);

        return $this->unduhFile($tugas);
    }

    public function unduhJawaban(PengumpulanTugas $pengumpulan): Response
    {
        $tugas = $pengumpulan->tugas;
        $kelas = $tugas->kelas;
        $pengguna = auth()->user();
        abort_unless($kelas, 404);

        $boleh = $this->bolehUbah($pengguna, $kelas)
            || ($pengguna->isMahasiswa() && $pengguna->mahasiswa?->id === $pengumpulan->mahasiswa_id);

        abort_unless($boleh, 403);

        return $this->unduhFile($pengumpulan);
    }

    private function unduhFile(object $item): Response
    {
        if ($item->file_drive_id) {
            $konten = app(UnggahanService::class)->unduhDariDrive($item->file_drive_id);
            abort_if($konten === null, 404, 'Berkas tidak ditemukan.');

            return response($konten, 200, [
                'Content-Type' => $item->file_mime ?: 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="'.$this->namaFile($item).'"',
            ]);
        }

        if ($item->file_path && Storage::disk('unggahan')->exists($item->file_path)) {
            return Storage::disk('unggahan')->download($item->file_path, $this->namaFile($item));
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

    private function validasiTugas(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'tenggat_at' => ['nullable', 'date'],
            'nilai_maksimal' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', 'in:draft,terbit'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ], [], [
            'judul' => 'judul tugas',
            'tenggat_at' => 'tenggat',
            'nilai_maksimal' => 'nilai maksimal',
            'file' => 'lampiran soal',
        ]);
    }

    private function simpanFile(Request $request): array
    {
        $file = $request->file('file');
        if (! $file) {
            return [];
        }

        $hasil = app(UnggahanService::class)->simpan($file, 'lms/tugas', now()->year);

        return [
            'file_penyimpanan' => $hasil['penyimpanan'] ?? $hasil['driver'] ?? null,
            'file_path' => $hasil['path'] ?? null,
            'file_drive_id' => $hasil['drive_id'] ?? $hasil['file_id'] ?? null,
            'file_nama' => $hasil['nama'] ?? $file->getClientOriginalName(),
            'file_mime' => $hasil['mime'] ?? $file->getMimeType(),
            'file_ukuran' => $file->getSize(),
        ];
    }

    private function labelStatus(?PengumpulanTugas $pengumpulan): string
    {
        if ($pengumpulan === null) {
            return 'Belum kumpul';
        }

        if ($pengumpulan->sudahDinilai()) {
            return 'Sudah dinilai';
        }

        return $pengumpulan->terlambat ? 'Terkumpul (terlambat)' : 'Terkumpul';
    }

    private function labelKemiripan(?CekKemiripan $cek): string
    {
        if ($cek === null) {
            return 'Belum dicek';
        }

        if ($cek->status_ekstraksi !== 'berhasil') {
            return 'Galat';
        }

        return number_format((float) $cek->persentase, 0).' %';
    }

    /**
     * @param  array<int>  $pengumpulanIds
     * @return array<int, CekKemiripan>
     */
    private function cekTerbaruMap(array $pengumpulanIds): array
    {
        if (empty($pengumpulanIds)) {
            return [];
        }

        $daftar = CekKemiripan::query()
            ->where('jenis_dokumen', 'tugas')
            ->whereIn('dokumen_id', $pengumpulanIds)
            ->orderByDesc('created_at')
            ->get();

        $map = [];
        foreach ($daftar as $cek) {
            if (! isset($map[$cek->dokumen_id])) {
                $map[$cek->dokumen_id] = $cek;
            }
        }

        return $map;
    }

    private function perluDicek(?CekKemiripan $cek, int $ambang): bool
    {
        if ($cek === null || $cek->status_ekstraksi !== 'berhasil') {
            return true;
        }

        return (float) $cek->persentase >= $ambang;
    }

    private function namaFile(object $item): string
    {
        return $item->file_nama ?: ('berkas-'.$item->id);
    }
}
