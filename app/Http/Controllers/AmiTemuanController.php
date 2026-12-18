<?php

namespace App\Http\Controllers;

use App\Models\AmiAuditor;
use App\Models\AmiInstrumen;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\AmiTemuanRiwayat;
use App\Models\AmiTindakanKoreksi;
use App\Models\Prodi;
use App\Models\SpmiStandar;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AmiTemuanController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $temuan = AmiTemuan::with(['periode', 'standar', 'unitKerja', 'prodi', 'auditor'])
            ->withCount(['tindakan', 'riwayat'])
            ->when($request->filled('periode_id'), fn ($query) => $query->where('periode_id', $request->integer('periode_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->query('kategori')))
            ->when($request->filled('q'), fn ($query) => $query->where('uraian', 'like', '%'.$request->query('q').'%'))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('ami.temuan.index', [
            'temuan' => $temuan,
            'periode' => AmiPeriode::orderByDesc('tahun')->get(),
            'filter' => [
                'periode_id' => $request->query('periode_id'),
                'status' => $request->query('status'),
                'kategori' => $request->query('kategori'),
                'q' => $request->query('q'),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.temuan.form', $this->dataForm(new AmiTemuan([
            'tanggal' => today(),
            'status' => 'terbuka',
            'kategori' => 'minor',
            'periode_id' => $request->query('periode_id'),
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $temuan = AmiTemuan::create($this->dataValid($request));

        AmiTemuanRiwayat::create([
            'temuan_id' => $temuan->id,
            'user_id' => $request->user()->id,
            'aksi' => 'temuan_dibuat',
            'keterangan' => 'Temuan audit dicatat.',
        ]);

        return redirect()->route('ami.temuan.show', $temuan)->with('sukses', 'Temuan audit disimpan.');
    }

    public function show(AmiTemuan $temuan): View
    {
        $this->pastikanStafMutu();

        $temuan->load([
            'periode', 'standar', 'unitKerja', 'prodi', 'auditor', 'instrumen',
            'tindakan.diverifikasiOleh', 'riwayat.user', 'riwayat.tindakan',
        ]);

        return view('ami.temuan.show', [
            'temuan' => $temuan,
            'bisaKelola' => (bool) auth()->user()?->isAdminSpmi(),
        ]);
    }

    public function edit(AmiTemuan $temuan): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.temuan.form', $this->dataForm($temuan));
    }

    public function update(Request $request, AmiTemuan $temuan): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $sebelum = $temuan->status;
        $data = $this->dataValid($request);
        $temuan->update($data);

        if ($sebelum !== $temuan->status) {
            AmiTemuanRiwayat::create([
                'temuan_id' => $temuan->id,
                'user_id' => $request->user()->id,
                'aksi' => 'status_diubah',
                'keterangan' => 'Status berubah dari '.$sebelum.' menjadi '.$temuan->status.'.',
            ]);
        }

        return redirect()->route('ami.temuan.show', $temuan)->with('sukses', 'Temuan audit diperbarui.');
    }

    public function destroy(AmiTemuan $temuan): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $temuan->delete();

        return redirect()->route('ami.temuan.index')->with('sukses', 'Temuan audit dihapus.');
    }

    public function tindakanStore(Request $request, AmiTemuan $temuan): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $request->validate([
            'tindakan' => ['required', 'string', 'max:5000'],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'tenggat' => ['nullable', 'date'],
            'catatan_pelaksana' => ['nullable', 'string', 'max:3000'],
        ], [], [
            'tindakan' => 'uraian tindakan koreksi',
            'penanggung_jawab' => 'penanggung jawab',
        ]);

        $tindakan = $temuan->tindakan()->create(array_merge($data, [
            'status_verifikasi' => 'menunggu',
        ]));

        if ($temuan->status === 'terbuka') {
            $temuan->update(['status' => 'dalam_perbaikan']);
        }

        AmiTemuanRiwayat::create([
            'temuan_id' => $temuan->id,
            'tindakan_koreksi_id' => $tindakan->id,
            'user_id' => $request->user()->id,
            'aksi' => 'tindakan_ditambahkan',
            'keterangan' => 'Tindakan koreksi ditambahkan: '.$tindakan->tindakan,
        ]);

        return back()->with('sukses', 'Tindakan koreksi disimpan.');
    }

    public function tindakanVerifikasi(Request $request, AmiTemuan $temuan, AmiTindakanKoreksi $tindakan): RedirectResponse
    {
        $this->pastikanKelolaSpmi();
        abort_unless($tindakan->temuan_id === $temuan->id, 404);

        $data = $request->validate([
            'hasil' => ['required', Rule::in(['diterima', 'ditolak'])],
            'catatan_verifikasi' => ['nullable', 'string', 'max:3000'],
        ], [], [
            'hasil' => 'hasil verifikasi',
            'catatan_verifikasi' => 'catatan verifikasi',
        ]);

        $tindakan->update([
            'status_verifikasi' => $data['hasil'],
            'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            'diverifikasi_oleh_id' => $request->user()->id,
            'diverifikasi_at' => now(),
        ]);

        $masihAdaTertunda = $temuan->tindakan()
            ->whereIn('status_verifikasi', ['menunggu', 'ditolak'])
            ->exists();

        $statusBaru = ($data['hasil'] === 'diterima' && ! $masihAdaTertunda) ? 'selesai' : 'dalam_perbaikan';
        $temuan->update(['status' => $statusBaru]);

        AmiTemuanRiwayat::create([
            'temuan_id' => $temuan->id,
            'tindakan_koreksi_id' => $tindakan->id,
            'user_id' => $request->user()->id,
            'aksi' => 'verifikasi_'.$data['hasil'],
            'keterangan' => 'Verifikasi ketua auditor: '.$data['hasil']
                .($data['catatan_verifikasi'] ? ' - '.$data['catatan_verifikasi'] : '')
                .'. Status temuan: '.$statusBaru.'.',
        ]);

        return back()->with('sukses', $data['hasil'] === 'diterima'
            ? ($statusBaru === 'selesai' ? 'Tindakan diterima dan temuan ditutup.' : 'Tindakan diterima.')
            : 'Tindakan ditolak, temuan tetap dalam perbaikan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(AmiTemuan $temuan): array
    {
        return [
            'temuan' => $temuan,
            'periode' => AmiPeriode::orderByDesc('tahun')->get(),
            'standar' => SpmiStandar::orderBy('nomor_urut')->orderBy('kode')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'auditor' => AmiAuditor::orderBy('nama')->get(),
            'instrumen' => AmiInstrumen::with('standar')->orderByDesc('id')->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request): array
    {
        return $request->validate([
            'periode_id' => ['required', 'integer', 'exists:ami_periode,id'],
            'instrumen_id' => ['nullable', 'integer', 'exists:ami_instrumen,id'],
            'uraian' => ['required', 'string', 'max:5000'],
            'kategori' => ['required', Rule::in(array_keys(AmiTemuan::opsiKategori()))],
            'standar_id' => ['nullable', 'integer', 'exists:spmi_standar,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'auditor_id' => ['nullable', 'integer', 'exists:ami_auditor,id'],
            'tanggal' => ['required', 'date'],
            'status' => ['required', Rule::in(array_keys(AmiTemuan::opsiStatus()))],
        ], [], [
            'periode_id' => 'periode AMI',
            'uraian' => 'uraian temuan',
            'kategori' => 'kategori temuan',
            'tanggal' => 'tanggal temuan',
        ]);
    }
}
