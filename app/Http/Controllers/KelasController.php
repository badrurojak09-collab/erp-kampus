<?php

namespace App\Http\Controllers;

use App\Http\Requests\KelasRequest;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\TahunAkademik;
use App\Services\KalenderAkademikService;
use App\Services\PenilaianService;
use App\Services\RekapPresensiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Kelas::class);

        $tahunAkademikId = $request->integer('tahun_akademik') ?: TahunAkademik::aktif()->value('id');

        $daftarKelas = Kelas::query()
            ->untukPengguna($request->user())
            ->when($tahunAkademikId, fn ($query) => $query->where('tahun_akademik_id', $tahunAkademikId))
            ->when($request->filled('q'), fn ($query) => $query->whereHas('mataKuliah', fn ($sub) => $sub
                ->where('nama', 'like', '%'.$request->query('q').'%')
                ->orWhere('kode', 'like', '%'.$request->query('q').'%')))
            ->with(['mataKuliah.prodi', 'dosen', 'tahunAkademik'])
            ->withCount(['krsItem as pendaftar_count' => fn ($query) => $query
                ->whereHas('krs', fn ($sub) => $sub->whereIn('status', ['diajukan', 'disetujui']))])
            ->orderBy('mata_kuliah_id')
            ->orderBy('kode_kelas')
            ->paginate(12)
            ->withQueryString();

        return view('siakad.kelas.index', [
            'daftarKelas' => $daftarKelas,
            'daftarTahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
            'tahunAkademikId' => $tahunAkademikId,
            'kataKunci' => $request->query('q'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Kelas::class);

        return view('siakad.kelas.form', $this->dataForm(new Kelas, $request));
    }

    public function store(KelasRequest $request): RedirectResponse
    {
        Kelas::create($request->validated());

        return redirect()
            ->route('kelas.index')
            ->with('sukses', 'Kelas kuliah berhasil ditambahkan.');
    }

    public function show(Kelas $kelas, PenilaianService $penilaian, KalenderAkademikService $kalender, RekapPresensiService $rekapPresensi): View
    {
        $this->authorize('view', $kelas);

        $kelas->load(['mataKuliah.prodi', 'dosen', 'tahunAkademik', 'komponenNilai']);

        $mahasiswa = $kelas->mahasiswaTerdaftar();
        $rekapAbsensi = $kelas->absensi()
            ->selectRaw('mahasiswa_id, status, count(*) as jumlah')
            ->groupBy('mahasiswa_id', 'status')
            ->get()
            ->groupBy('mahasiswa_id');

        $jadwalPertemuan = $kelas->tahunAkademik !== null
            ? $kalender->tanggalPertemuan($kelas->tahunAkademik, $kelas->hari)
            : [];

        return view('siakad.kelas.show', [
            'kelas' => $kelas,
            'mahasiswa' => $mahasiswa,
            'rekapAbsensi' => $rekapAbsensi,
            'hasilNilai' => $penilaian->hasilKelas($kelas),
            'jumlahPertemuan' => (int) $kelas->absensi()->max('pertemuan'),
            'jadwalPertemuan' => $jadwalPertemuan,
            'prosesAkademik' => $kelas->tahunAkademik !== null ? $kalender->prosesAkademik($kelas->tahunAkademik) : [],
            'rekapPresensi' => $rekapPresensi->rekapKelas($kelas),
            'labelStatusKehadiran' => fn (string $status) => $rekapPresensi->labelStatus($status),
        ]);
    }

    public function edit(Kelas $kelas, Request $request): View
    {
        $this->authorize('update', $kelas);

        return view('siakad.kelas.form', $this->dataForm($kelas, $request));
    }

    public function update(KelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $this->authorize('update', $kelas);

        $kelas->update($request->validated());

        return redirect()
            ->route('kelas.index')
            ->with('sukses', 'Kelas kuliah berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        $this->authorize('delete', $kelas);

        if ($kelas->krsItem()->exists()) {
            return back()->with('gagal', 'Kelas tidak dapat dihapus karena sudah dipilih pada KRS mahasiswa.');
        }

        $kelas->delete();

        return redirect()
            ->route('kelas.index')
            ->with('sukses', 'Kelas kuliah berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Kelas $kelas, Request $request): array
    {
        $pengguna = $request->user();

        $mataKuliah = MataKuliah::with(['prodi', 'prasyarat'])
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->where('prodi_id', $pengguna->prodi_id))
            ->orderBy('nama')
            ->get();

        $dosen = Dosen::with('prodi')
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->where('prodi_id', $pengguna->prodi_id))
            ->orderBy('nama')
            ->get();

        return [
            'kelas' => $kelas,
            'daftarMataKuliah' => $mataKuliah,
            'daftarDosen' => $dosen,
            'daftarTahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
        ];
    }
}
