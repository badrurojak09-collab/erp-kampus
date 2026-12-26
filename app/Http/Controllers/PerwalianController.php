<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\CatatanPerwalian;
use App\Models\Mahasiswa;
use App\Services\AuditLogService;
use App\Services\ExcelService;
use App\Services\PdfService;
use App\Services\PenilaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerwalianController extends Controller
{
    public function index(Request $request, PenilaianService $penilaian): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehKelola($pengguna), 403);

        $query = Mahasiswa::query()->with(['prodi', 'dosenWali']);

        if ($pengguna->isDosen()) {
            $query->where('dosen_wali_id', $pengguna->dosen_id);
        } elseif ($pengguna->isOperatorProdi()) {
            $query->where('prodi_id', $pengguna->prodi_id);
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', '%'.$q.'%')
                    ->orWhere('nim', 'like', '%'.$q.'%');
            });
        }

        if ($request->filled('prodi_id')) {
            $query->where('prodi_id', (int) $request->input('prodi_id'));
        }

        if ($request->filled('angkatan')) {
            $query->where('angkatan', (int) $request->input('angkatan'));
        }

        $mahasiswa = $query->orderBy('nama')->paginate(15)->withQueryString();

        $ringkasan = [];
        foreach ($mahasiswa as $mhs) {
            $ringkasan[$mhs->id] = $this->ringkasanMahasiswa($mhs, $penilaian);
        }

        return view('siakad.perwalian.index', [
            'mahasiswa' => $mahasiswa,
            'ringkasan' => $ringkasan,
            'pengguna' => $pengguna,
        ]);
    }

    public function show(Request $request, Mahasiswa $mahasiswa, PenilaianService $penilaian): View
    {
        $pengguna = $request->user();
        $this->authorizeMahasiswa($pengguna, $mahasiswa);

        $mahasiswa->load(['prodi', 'dosenWali']);
        $catatan = CatatanPerwalian::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('siakad.perwalian.show', [
            'mahasiswa' => $mahasiswa,
            'catatan' => $catatan,
            'ringkasan' => $this->ringkasanMahasiswa($mahasiswa, $penilaian),
            'pengguna' => $pengguna,
        ]);
    }

    public function store(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $pengguna = $request->user();
        $this->authorizeMahasiswa($pengguna, $mahasiswa);

        $dosenWaliId = $mahasiswa->dosen_wali_id;
        abort_if($dosenWaliId === null, 422, 'Mahasiswa belum memiliki dosen wali.');

        if ($pengguna->isDosen() && $pengguna->dosen_id !== $dosenWaliId) {
            abort(403);
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:'.implode(',', array_keys(CatatanPerwalian::JENIS))],
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'status_tindak_lanjut' => ['nullable', 'in:'.implode(',', array_keys(CatatanPerwalian::STATUS))],
            'tindak_lanjut' => ['nullable', 'string'],
            'catatan_pihak_terkait' => ['nullable', 'string'],
            'is_pertemuan' => ['nullable', 'boolean'],
            'mahasiswa_hadir' => ['nullable', 'boolean'],
            'hasil_pertemuan' => ['nullable', 'string'],
        ]);

        $catatan = CatatanPerwalian::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $dosenWaliId,
            'tanggal' => $data['tanggal'],
            'jenis' => $data['jenis'],
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'status_tindak_lanjut' => $data['status_tindak_lanjut'] ?? 'terbuka',
            'tindak_lanjut' => $data['tindak_lanjut'] ?? null,
            'catatan_pihak_terkait' => $data['catatan_pihak_terkait'] ?? null,
            'is_pertemuan' => (bool) ($data['is_pertemuan'] ?? false),
            'mahasiswa_hadir' => $data['mahasiswa_hadir'] ?? null,
            'hasil_pertemuan' => $data['hasil_pertemuan'] ?? null,
            'dibuat_oleh_id' => $pengguna->id,
        ]);

        app(AuditLogService::class)->catat(
            'buat_catatan_perwalian',
            CatatanPerwalian::class,
            $catatan->id,
            null,
            ['mahasiswa_id' => $mahasiswa->id, 'judul' => $catatan->judul, 'status' => $catatan->status_tindak_lanjut]
        );

        return redirect()
            ->route('perwalian.show', $mahasiswa)
            ->with('sukses', 'Catatan perwalian disimpan.');
    }

    public function update(Request $request, CatatanPerwalian $catatan): RedirectResponse
    {
        $pengguna = $request->user();
        $this->authorizeCatatan($pengguna, $catatan);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:'.implode(',', array_keys(CatatanPerwalian::JENIS))],
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'status_tindak_lanjut' => ['required', 'in:'.implode(',', array_keys(CatatanPerwalian::STATUS))],
            'tindak_lanjut' => ['nullable', 'string'],
            'catatan_pihak_terkait' => ['nullable', 'string'],
            'is_pertemuan' => ['nullable', 'boolean'],
            'mahasiswa_hadir' => ['nullable', 'boolean'],
            'hasil_pertemuan' => ['nullable', 'string'],
        ]);

        $lama = $catatan->toArray();
        $catatan->update([
            'tanggal' => $data['tanggal'],
            'jenis' => $data['jenis'],
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'status_tindak_lanjut' => $data['status_tindak_lanjut'],
            'tindak_lanjut' => $data['tindak_lanjut'] ?? null,
            'catatan_pihak_terkait' => $data['catatan_pihak_terkait'] ?? null,
            'is_pertemuan' => (bool) ($data['is_pertemuan'] ?? false),
            'mahasiswa_hadir' => $data['mahasiswa_hadir'] ?? null,
            'hasil_pertemuan' => $data['hasil_pertemuan'] ?? null,
        ]);

        app(AuditLogService::class)->catat(
            'ubah_catatan_perwalian',
            CatatanPerwalian::class,
            $catatan->id,
            $lama,
            $catatan->fresh()->toArray()
        );

        return redirect()
            ->route('perwalian.show', $catatan->mahasiswa_id)
            ->with('sukses', 'Catatan perwalian diperbarui.');
    }

    public function tutup(Request $request, CatatanPerwalian $catatan): RedirectResponse
    {
        $pengguna = $request->user();
        $this->authorizeCatatan($pengguna, $catatan);

        $catatan->update(['status_tindak_lanjut' => 'selesai']);

        app(AuditLogService::class)->catat(
            'tutup_catatan_perwalian',
            CatatanPerwalian::class,
            $catatan->id,
            ['status_tindak_lanjut' => 'terbuka'],
            ['status_tindak_lanjut' => 'selesai']
        );

        return redirect()
            ->route('perwalian.show', $catatan->mahasiswa_id)
            ->with('sukses', 'Catatan perwalian ditutup.');
    }

    public function pdf(Mahasiswa $mahasiswa, PdfService $pdf): Response
    {
        $pengguna = request()->user();
        $this->authorizeMahasiswa($pengguna, $mahasiswa);

        $mahasiswa->load(['prodi', 'dosenWali']);
        $catatan = CatatanPerwalian::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return $pdf->render(
            'siakad.perwalian.pdf',
            [
                'mahasiswa' => $mahasiswa,
                'catatan' => $catatan,
                'ringkasan' => $this->ringkasanMahasiswa($mahasiswa, app(PenilaianService::class)),
            ],
            'perwalian-'.$mahasiswa->nim.'.pdf',
            true
        );
    }

    public function mahasiswaIndex(Request $request): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna->isMahasiswa() && $pengguna->mahasiswa !== null, 403);

        $mahasiswa = $pengguna->mahasiswa;
        $catatan = CatatanPerwalian::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->with('dosenWali')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('siakad.perwalian.mahasiswa', [
            'mahasiswa' => $mahasiswa,
            'catatan' => $catatan,
        ]);
    }

    public function baca(Request $request, CatatanPerwalian $catatan): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna->isMahasiswa() && $pengguna->mahasiswa?->id === $catatan->mahasiswa_id, 403);

        if ($catatan->dilihat_mahasiswa_at === null) {
            $catatan->update(['dilihat_mahasiswa_at' => now()]);
        }

        return redirect()->route('perwalian.mahasiswa.index')->with('sukses', 'Catatan ditandai sudah dibaca.');
    }

    public function tanggapi(Request $request, CatatanPerwalian $catatan): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna->isMahasiswa() && $pengguna->mahasiswa?->id === $catatan->mahasiswa_id, 403);

        $data = $request->validate([
            'tanggapan_mahasiswa' => ['required', 'string'],
        ]);

        $catatan->update([
            'tanggapan_mahasiswa' => $data['tanggapan_mahasiswa'],
            'tanggapan_at' => now(),
        ]);

        return redirect()->route('perwalian.mahasiswa.index')->with('sukses', 'Tanggapan disimpan.');
    }

    public function eksporCsv(Request $request): StreamedResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehKelola($pengguna), 403);

        $rows = $this->queryCatatan($pengguna, $request);

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['NIM', 'Nama', 'Dosen Wali', 'Tanggal', 'Jenis', 'Judul', 'Status', 'Pertemuan', 'Tanggapan Mahasiswa'], ';');
            foreach ($rows as $catatan) {
                fputcsv($handle, [
                    $catatan->mahasiswa?->nim,
                    $catatan->mahasiswa?->nama,
                    $catatan->dosenWali?->nama,
                    $catatan->tanggal?->format('Y-m-d'),
                    $catatan->label_jenis,
                    $catatan->judul,
                    $catatan->label_status,
                    $catatan->is_pertemuan ? 'Ya' : 'Tidak',
                    $catatan->tanggapan_mahasiswa,
                ], ';');
            }
            fclose($handle);
        }, 'catatan-perwalian.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eksporXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehKelola($pengguna), 403);

        $rows = $this->queryCatatan($pengguna, $request);

        $data = $rows->map(fn (CatatanPerwalian $catatan) => [
            $catatan->mahasiswa?->nim,
            $catatan->mahasiswa?->nama,
            $catatan->dosenWali?->nama,
            $catatan->tanggal?->format('Y-m-d'),
            $catatan->label_jenis,
            $catatan->judul,
            $catatan->label_status,
            $catatan->is_pertemuan ? 'Ya' : 'Tidak',
            $catatan->tanggapan_mahasiswa,
        ])->all();

        return $excel->ekspor(
            'catatan-perwalian.xlsx',
            'Catatan Perwalian',
            ['NIM', 'Nama', 'Dosen Wali', 'Tanggal', 'Jenis', 'Judul', 'Status', 'Pertemuan', 'Tanggapan Mahasiswa'],
            $data,
            [12, 24, 24, 12, 16, 28, 16, 12, 30],
        );
    }

    private function queryCatatan($pengguna, Request $request)
    {
        $query = CatatanPerwalian::query()->with(['mahasiswa', 'dosenWali']);

        if ($pengguna->isDosen()) {
            $query->where('dosen_wali_id', $pengguna->dosen_id);
        }

        if ($request->filled('mahasiswa_id')) {
            $query->where('mahasiswa_id', (int) $request->input('mahasiswa_id'));
        }

        return $query->orderByDesc('tanggal')->orderByDesc('id')->get();
    }

    private function bolehKelola($pengguna): bool
    {
        return $pengguna->hasRole('super_admin')
            || $pengguna->isAdminAkademik()
            || $pengguna->isOperatorProdi()
            || $pengguna->isDosen();
    }

    private function authorizeMahasiswa($pengguna, Mahasiswa $mahasiswa): void
    {
        if ($pengguna->hasRole('super_admin') || $pengguna->isAdminAkademik() || $pengguna->isOperatorProdi()) {
            return;
        }

        if ($pengguna->isDosen() && $pengguna->dosen_id === $mahasiswa->dosen_wali_id) {
            return;
        }

        abort(403);
    }

    private function authorizeCatatan($pengguna, CatatanPerwalian $catatan): void
    {
        if ($pengguna->hasRole('super_admin') || $pengguna->isAdminAkademik()) {
            return;
        }

        if ($pengguna->isDosen() && $pengguna->dosen_id === $catatan->dosen_wali_id) {
            return;
        }

        abort(403);
    }

    private function ringkasanMahasiswa(Mahasiswa $mahasiswa, PenilaianService $penilaian): array
    {
        $ipk = $penilaian->ipk($mahasiswa);
        $sks = $penilaian->sksLulus($mahasiswa);

        $total = Absensi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->count();
        $hadir = Absensi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'hadir')
            ->count();
        $kehadiran = $total > 0 ? round($hadir / $total * 100, 2) : null;

        $catatanTerbuka = CatatanPerwalian::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status_tindak_lanjut', 'terbuka')
            ->count();

        return [
            'ipk' => $ipk,
            'sks' => $sks,
            'kehadiran' => $kehadiran,
            'catatan_terbuka' => $catatanTerbuka,
        ];
    }
}
