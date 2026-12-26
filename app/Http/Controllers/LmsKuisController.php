<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Kuis;
use App\Models\KuisJawaban;
use App\Models\KuisPercobaan;
use App\Models\KuisPilihan;
use App\Models\KuisSoal;
use App\Models\User;
use App\Services\ExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LmsKuisController extends Controller
{
    public function show(Request $request, Kelas $kelas, Kuis $kuis): View
    {
        $pengguna = $request->user();
        abort_unless($kuis->kelas_id === $kelas->id, 404);
        abort_unless($this->bolehLihat($pengguna, $kelas), 403);

        $bolehUbah = $this->bolehUbah($pengguna, $kelas);

        $percobaanSaya = collect();
        if ($pengguna->isMahasiswa()) {
            $percobaanSaya = KuisPercobaan::query()
                ->where('kuis_id', $kuis->id)
                ->where('mahasiswa_id', $pengguna->mahasiswa?->id)
                ->orderByDesc('created_at')
                ->get();
        }

        $daftarPercobaan = collect();
        if ($bolehUbah) {
            $daftarPercobaan = KuisPercobaan::query()
                ->where('kuis_id', $kuis->id)
                ->with(['mahasiswa', 'jawaban'])
                ->orderByDesc('created_at')
                ->get();
        }

        return view('lms.kuis.show', [
            'kelas' => $kelas,
            'kuis' => $kuis,
            'bolehUbah' => $bolehUbah,
            'percobaanSaya' => $percobaanSaya,
            'daftarPercobaan' => $daftarPercobaan,
        ]);
    }

    public function store(Request $request, Kelas $kelas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $data = $this->validasiKuis($request);

        Kuis::create(array_merge($data, [
            'kelas_id' => $kelas->id,
            'created_by' => $pengguna->id,
        ]));

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Kuis disimpan.');
    }

    public function edit(Request $request, Kelas $kelas, Kuis $kuis): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id, 404);

        return view('lms.kuis.edit', [
            'kelas' => $kelas,
            'kuis' => $kuis,
        ]);
    }

    public function update(Request $request, Kelas $kelas, Kuis $kuis): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id, 404);

        $data = $this->validasiKuis($request);
        $kuis->update($data);

        return redirect()->route('lms.kuis.show', [$kelas, $kuis])->with('sukses', 'Kuis diperbarui.');
    }

    public function destroy(Request $request, Kelas $kelas, Kuis $kuis): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id, 404);

        $kuis->delete();

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Kuis dihapus.');
    }

    public function toggle(Request $request, Kelas $kelas, Kuis $kuis): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id, 404);

        $kuis->update([
            'status' => $kuis->status === 'terbit' ? 'draft' : 'terbit',
        ]);

        return redirect()->route('lms.kelas.show', $kelas)->with('sukses', 'Status kuis diperbarui.');
    }

    public function soalStore(Request $request, Kelas $kelas, Kuis $kuis): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id, 404);

        $data = $request->validate([
            'jenis' => ['required', 'in:pg,isian'],
            'pertanyaan' => ['required', 'string'],
            'bobot' => ['nullable', 'integer', 'min:1', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'pilihan_teks' => ['required_if:jenis,pg', 'string'],
            'benar' => ['required_if:jenis,pg', 'integer', 'min:0'],
            'jawaban_isian' => ['required_if:jenis,isian', 'string'],
        ], [], [
            'pertanyaan' => 'pertanyaan',
            'pilihan' => 'pilihan',
            'jawaban_isian' => 'jawaban benar',
        ]);

        $soal = KuisSoal::create([
            'kuis_id' => $kuis->id,
            'jenis' => $data['jenis'],
            'pertanyaan' => $data['pertanyaan'],
            'bobot' => (int) ($data['bobot'] ?? 1),
            'urutan' => (int) ($data['urutan'] ?? ($kuis->soal()->max('urutan') + 1)),
        ]);

        if ($data['jenis'] === 'pg') {
            $pilihanList = preg_split('/\r?\n/', (string) $data['pilihan_teks']);
            $index = 0;
            foreach ($pilihanList as $teks) {
                $teks = trim($teks);
                if ($teks === '') {
                    continue;
                }
                KuisPilihan::create([
                    'soal_id' => $soal->id,
                    'teks' => $teks,
                    'benar' => (int) $data['benar'] === $index,
                    'urutan' => $index,
                ]);
                $index++;
            }
        } else {
            foreach (preg_split('/\r?\n/', (string) $data['jawaban_isian']) as $index => $jawaban) {
                $jawaban = trim($jawaban);
                if ($jawaban === '') {
                    continue;
                }
                KuisPilihan::create([
                    'soal_id' => $soal->id,
                    'teks' => $jawaban,
                    'benar' => true,
                    'urutan' => $index,
                ]);
            }
        }

        return redirect()->route('lms.kuis.show', [$kelas, $kuis])->with('sukses', 'Soal disimpan.');
    }

    public function soalUpdate(Request $request, Kelas $kelas, Kuis $kuis, KuisSoal $soal): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id && $soal->kuis_id === $kuis->id, 404);

        $data = $request->validate([
            'pertanyaan' => ['required', 'string'],
            'bobot' => ['nullable', 'integer', 'min:1', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'pilihan_teks' => ['nullable', 'string'],
            'benar' => ['nullable', 'integer', 'min:0'],
            'jawaban_isian' => ['nullable', 'string'],
        ], [], [
            'pertanyaan' => 'pertanyaan',
        ]);

        $soal->update([
            'pertanyaan' => $data['pertanyaan'],
            'bobot' => (int) ($data['bobot'] ?? $soal->bobot),
            'urutan' => (int) ($data['urutan'] ?? $soal->urutan),
        ]);

        if ($soal->jenis === 'pg' && isset($data['pilihan_teks'])) {
            $soal->pilihan()->delete();
            $pilihanList = preg_split('/\r?\n/', (string) $data['pilihan_teks']);
            $index = 0;
            foreach ($pilihanList as $teks) {
                $teks = trim($teks);
                if ($teks === '') {
                    continue;
                }
                KuisPilihan::create([
                    'soal_id' => $soal->id,
                    'teks' => $teks,
                    'benar' => isset($data['benar']) && (int) $data['benar'] === $index,
                    'urutan' => $index,
                ]);
                $index++;
            }
        }

        if ($soal->jenis === 'isian' && isset($data['jawaban_isian'])) {
            $soal->pilihan()->delete();
            foreach (preg_split('/\r?\n/', (string) $data['jawaban_isian']) as $index => $jawaban) {
                $jawaban = trim($jawaban);
                if ($jawaban === '') {
                    continue;
                }
                KuisPilihan::create([
                    'soal_id' => $soal->id,
                    'teks' => $jawaban,
                    'benar' => true,
                    'urutan' => $index,
                ]);
            }
        }

        return redirect()->route('lms.kuis.show', [$kelas, $kuis])->with('sukses', 'Soal diperbarui.');
    }

    public function soalDestroy(Request $request, Kelas $kelas, Kuis $kuis, KuisSoal $soal): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id && $soal->kuis_id === $kuis->id, 404);

        $soal->delete();

        return redirect()->route('lms.kuis.show', [$kelas, $kuis])->with('sukses', 'Soal dihapus.');
    }

    public function mulai(Request $request, Kuis $kuis): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna->isMahasiswa(), 403);

        $kelas = $kuis->kelas;
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);
        abort_unless($kuis->sedangDibuka(), 403);

        $mahasiswaId = $pengguna->mahasiswa?->id;
        abort_if($mahasiswaId === null, 403);

        $sedang = KuisPercobaan::query()
            ->where('kuis_id', $kuis->id)
            ->where('mahasiswa_id', $mahasiswaId)
            ->whereNull('selesai_at')
            ->first();

        if ($sedang) {
            if ($sedang->waktuHabis()) {
                $this->nilaiPercobaan($sedang);
            } else {
                return redirect()->route('lms.kuis.kerjakan', [$kuis, $sedang]);
            }
        }

        $selesaiCount = KuisPercobaan::query()
            ->where('kuis_id', $kuis->id)
            ->where('mahasiswa_id', $mahasiswaId)
            ->whereNotNull('selesai_at')
            ->count();

        if ($selesaiCount >= (int) $kuis->max_percobaan) {
            return redirect()->route('lms.kuis.show', [$kelas, $kuis])->with('gagal', 'Batas percobaan sudah tercapai.');
        }

        $soalIds = $kuis->soal()->pluck('id')->all();
        if ($kuis->acak_soal) {
            shuffle($soalIds);
        }

        $urutanPilihan = [];
        foreach ($soalIds as $soalId) {
            $pilihanIds = KuisSoal::find($soalId)?->pilihan()->pluck('id')->all() ?? [];
            if ($kuis->acak_pilihan) {
                shuffle($pilihanIds);
            }
            $urutanPilihan[(string) $soalId] = $pilihanIds;
        }

        $mulai = now();
        $batas = $this->hitungBatas($kuis, $mulai);

        $percobaan = KuisPercobaan::create([
            'kuis_id' => $kuis->id,
            'mahasiswa_id' => $mahasiswaId,
            'mulai_at' => $mulai,
            'batas_at' => $batas,
            'urutan_soal' => $soalIds,
            'urutan_pilihan' => $urutanPilihan,
            'status' => 'sedang',
        ]);

        return redirect()->route('lms.kuis.kerjakan', [$kuis, $percobaan]);
    }

    public function kerjakan(Request $request, Kuis $kuis, KuisPercobaan $percobaan): View
    {
        $pengguna = $request->user();
        abort_unless($percobaan->kuis_id === $kuis->id, 404);
        abort_unless($pengguna->isMahasiswa() && $percobaan->mahasiswa_id === $pengguna->mahasiswa?->id, 403);

        if ($percobaan->selesai()) {
            return redirect()->route('lms.kuis.hasil', [$kuis, $percobaan]);
        }

        if ($percobaan->waktuHabis()) {
            $this->nilaiPercobaan($percobaan);

            return redirect()->route('lms.kuis.hasil', [$kuis, $percobaan]);
        }

        $soalList = $this->soalUrutan($kuis, $percobaan);
        $jawabanMap = $percobaan->jawaban()->get()->keyBy('soal_id');

        return view('lms.kuis.kerjakan', [
            'kuis' => $kuis,
            'percobaan' => $percobaan,
            'soalList' => $soalList,
            'jawabanMap' => $jawabanMap,
        ]);
    }

    public function jawab(Request $request, Kuis $kuis, KuisPercobaan $percobaan): JsonResponse
    {
        $pengguna = $request->user();
        abort_unless($percobaan->kuis_id === $kuis->id, 404);
        abort_unless($pengguna->isMahasiswa() && $percobaan->mahasiswa_id === $pengguna->mahasiswa?->id, 403);

        if ($percobaan->selesai() || $percobaan->waktuHabis()) {
            return response()->json(['ok' => false, 'pesan' => 'Waktu habis.'], 422);
        }

        $data = $request->validate([
            'soal_id' => ['required', 'integer'],
            'pilihan_id' => ['nullable', 'integer'],
            'jawaban' => ['nullable', 'string'],
        ]);

        $soal = KuisSoal::query()->where('kuis_id', $kuis->id)->findOrFail($data['soal_id']);

        KuisJawaban::updateOrCreate(
            ['percobaan_id' => $percobaan->id, 'soal_id' => $soal->id],
            [
                'pilihan_id' => $data['pilihan_id'] ?? null,
                'jawaban' => $data['jawaban'] ?? null,
                'dijawab_at' => now(),
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function selesai(Request $request, Kuis $kuis, KuisPercobaan $percobaan): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($percobaan->kuis_id === $kuis->id, 404);
        abort_unless($pengguna->isMahasiswa() && $percobaan->mahasiswa_id === $pengguna->mahasiswa?->id, 403);

        if (! $percobaan->selesai()) {
            $this->nilaiPercobaan($percobaan);
        }

        return redirect()->route('lms.kuis.hasil', [$kuis, $percobaan]);
    }

    public function hasil(Request $request, Kuis $kuis, KuisPercobaan $percobaan): View
    {
        $pengguna = $request->user();
        abort_unless($percobaan->kuis_id === $kuis->id, 404);

        $bolehUbah = $this->bolehUbah($pengguna, $kuis->kelas);

        if (! $bolehUbah) {
            abort_unless($pengguna->isMahasiswa() && $percobaan->mahasiswa_id === $pengguna->mahasiswa?->id, 403);
        }

        if (! $percobaan->selesai() && $percobaan->waktuHabis()) {
            $this->nilaiPercobaan($percobaan);
        }

        $soalList = $this->soalUrutan($kuis, $percobaan);
        $jawabanMap = $percobaan->jawaban()->get()->keyBy('soal_id');

        return view('lms.kuis.hasil', [
            'kelas' => $kuis->kelas,
            'kuis' => $kuis,
            'percobaan' => $percobaan,
            'soalList' => $soalList,
            'jawabanMap' => $jawabanMap,
            'bolehUbah' => $bolehUbah,
        ]);
    }

    public function rekap(Request $request, Kelas $kelas, Kuis $kuis): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id, 404);

        $mahasiswa = $kelas->mahasiswaTerdaftar();
        $baris = $mahasiswa->map(function ($mhs) use ($kuis) {
            $percobaan = KuisPercobaan::query()
                ->where('kuis_id', $kuis->id)
                ->where('mahasiswa_id', $mhs->id)
                ->get();

            $selesai = $percobaan->whereNotNull('selesai_at');
            $terbaik = $selesai->max('nilai');
            $sedang = $percobaan->whereNull('selesai_at')->isNotEmpty();

            $status = 'Belum mengerjakan';
            if ($sedang) {
                $status = 'Sedang mengerjakan';
            } elseif ($selesai->isNotEmpty()) {
                $status = 'Selesai';
            }

            return [
                'mahasiswa' => $mhs,
                'status' => $status,
                'percobaan' => $percobaan->count(),
                'terbaik' => $terbaik,
            ];
        });

        return view('lms.kuis.rekap', [
            'kelas' => $kelas,
            'kuis' => $kuis,
            'baris' => $baris,
        ]);
    }

    public function rekapCsv(Request $request, Kelas $kelas, Kuis $kuis): StreamedResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id, 404);

        $mahasiswa = $kelas->mahasiswaTerdaftar();

        return response()->streamDownload(function () use ($mahasiswa, $kuis) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['NIM', 'Nama', 'Status', 'Jumlah Percobaan', 'Nilai Terbaik'], ';');

            foreach ($mahasiswa as $mhs) {
                $percobaan = KuisPercobaan::query()
                    ->where('kuis_id', $kuis->id)
                    ->where('mahasiswa_id', $mhs->id)
                    ->get();
                $selesai = $percobaan->whereNotNull('selesai_at');
                $sedang = $percobaan->whereNull('selesai_at')->isNotEmpty();

                $status = 'Belum mengerjakan';
                if ($sedang) {
                    $status = 'Sedang mengerjakan';
                } elseif ($selesai->isNotEmpty()) {
                    $status = 'Selesai';
                }

                fputcsv($handle, [
                    $mhs->nim,
                    $mhs->nama,
                    $status,
                    $percobaan->count(),
                    $selesai->max('nilai'),
                ], ';');
            }

            fclose($handle);
        }, 'rekap-kuis-'.$kuis->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function rekapXlsx(Request $request, Kelas $kelas, Kuis $kuis, ExcelService $excel): BinaryFileResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($kuis->kelas_id === $kelas->id, 404);

        $mahasiswa = $kelas->mahasiswaTerdaftar();
        $baris = [];

        foreach ($mahasiswa as $mhs) {
            $percobaan = KuisPercobaan::query()
                ->where('kuis_id', $kuis->id)
                ->where('mahasiswa_id', $mhs->id)
                ->get();
            $selesai = $percobaan->whereNotNull('selesai_at');
            $sedang = $percobaan->whereNull('selesai_at')->isNotEmpty();

            $status = 'Belum mengerjakan';
            if ($sedang) {
                $status = 'Sedang mengerjakan';
            } elseif ($selesai->isNotEmpty()) {
                $status = 'Selesai';
            }

            $baris[] = [
                $mhs->nim,
                $mhs->nama,
                $status,
                $percobaan->count(),
                $selesai->max('nilai'),
            ];
        }

        return $excel->ekspor(
            'rekap-kuis-'.$kuis->id.'.xlsx',
            'Rekap Kuis',
            ['NIM', 'Nama', 'Status', 'Jumlah Percobaan', 'Nilai Terbaik'],
            $baris,
            [14, 28, 22, 18, 14],
        );
    }

    private function validasiKuis(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'petunjuk' => ['nullable', 'string'],
            'mulai_at' => ['nullable', 'date'],
            'selesai_at' => ['nullable', 'date', 'after_or_equal:mulai_at'],
            'durasi_menit' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'max_percobaan' => ['nullable', 'integer', 'min:1', 'max:10'],
            'acak_soal' => ['nullable', 'boolean'],
            'acak_pilihan' => ['nullable', 'boolean'],
            'tampilkan_nilai' => ['nullable', 'boolean'],
            'nilai_lulus' => ['nullable', 'integer', 'min:0', 'max:100'],
            'status' => ['required', 'in:draft,terbit'],
        ], [], [
            'judul' => 'judul kuis',
            'mulai_at' => 'waktu mulai',
            'selesai_at' => 'waktu selesai',
            'durasi_menit' => 'durasi',
            'max_percobaan' => 'percobaan maksimal',
        ]);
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

    private function hitungBatas(Kuis $kuis, Carbon $mulai): Carbon
    {
        $batas = $mulai->copy();

        if ($kuis->durasi_menit) {
            $batas = $mulai->copy()->addMinutes((int) $kuis->durasi_menit);
        }

        if ($kuis->selesai_at !== null && $batas->gt($kuis->selesai_at)) {
            $batas = $kuis->selesai_at->copy();
        }

        if ($kuis->durasi_menit === null && $kuis->selesai_at === null) {
            $batas = $mulai->copy()->addDays(7);
        }

        return $batas;
    }

    private function soalUrutan(Kuis $kuis, KuisPercobaan $percobaan): Collection
    {
        $ids = $percobaan->urutan_soal ?? $kuis->soal()->pluck('id')->all();
        $soal = KuisSoal::query()->whereIn('id', $ids)->with('pilihan')->get()->keyBy('id');

        $ordered = collect();
        foreach ($ids as $id) {
            if (isset($soal[$id])) {
                $ordered->push($soal[$id]);
            }
        }

        foreach ($ordered as $item) {
            $urutan = $percobaan->urutan_pilihan[(string) $item->id] ?? null;
            if (is_array($urutan)) {
                $pilihan = $item->pilihan->keyBy('id');
                $orderedPilihan = collect();
                foreach ($urutan as $pid) {
                    if (isset($pilihan[$pid])) {
                        $orderedPilihan->push($pilihan[$pid]);
                    }
                }
                foreach ($pilihan as $pid => $p) {
                    if (! $orderedPilihan->contains('id', $pid)) {
                        $orderedPilihan->push($p);
                    }
                }
                $item->setRelation('pilihan', $orderedPilihan);
            }
        }

        return $ordered;
    }

    private function nilaiPercobaan(KuisPercobaan $percobaan): void
    {
        if ($percobaan->selesai()) {
            return;
        }

        $kuis = $percobaan->kuis;
        $ids = $percobaan->urutan_soal ?? $kuis->soal()->pluck('id')->all();
        $soal = KuisSoal::query()->whereIn('id', $ids)->with('pilihan')->get()->keyBy('id');
        $jawabanMap = $percobaan->jawaban()->get()->keyBy('soal_id');

        $totalBobot = 0;
        $benarBobot = 0;

        foreach ($ids as $id) {
            if (! isset($soal[$id])) {
                continue;
            }

            $item = $soal[$id];
            $totalBobot += (int) $item->bobot;

            $jawaban = $jawabanMap->get($id);
            $isBenar = false;

            if ($item->jenis === 'pg') {
                if ($jawaban && $jawaban->pilihan_id) {
                    $pilihan = $item->pilihan->firstWhere('id', $jawaban->pilihan_id);
                    $isBenar = (bool) ($pilihan?->benar);
                }
            } else {
                if ($jawaban && trim((string) $jawaban->jawaban) !== '') {
                    $normal = $this->normalisasi((string) $jawaban->jawaban);
                    foreach ($item->pilihan as $p) {
                        if ($this->normalisasi($p->teks) === $normal) {
                            $isBenar = true;
                            break;
                        }
                    }
                }
            }

            if ($jawaban) {
                $jawaban->update(['benar' => $isBenar]);
            } elseif ($isBenar === false) {
                // no jawaban stored
            }

            if ($isBenar) {
                $benarBobot += (int) $item->bobot;
            }
        }

        $nilai = $totalBobot > 0 ? round($benarBobot / $totalBobot * 100, 1) : 0.0;
        $lulus = $kuis->nilai_lulus !== null ? $nilai >= (float) $kuis->nilai_lulus : null;

        $percobaan->update([
            'selesai_at' => now(),
            'nilai' => $nilai,
            'lulus' => $lulus,
            'status' => now()->gte($percobaan->batas_at) ? 'waktu_habis' : 'selesai',
        ]);
    }

    private function normalisasi(string $teks): string
    {
        $teks = trim($teks);
        $teks = preg_replace('/\s+/u', ' ', $teks);

        return mb_strtolower($teks);
    }
}
