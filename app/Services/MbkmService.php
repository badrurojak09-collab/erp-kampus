<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MbkmAktivitas;
use App\Models\MbkmKonversi;
use App\Models\MbkmPendaftar;
use App\Models\MbkmProgram;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MbkmService
{
    public function __construct(
        private readonly PenilaianService $penilaian,
    ) {}

    public function daftar(Mahasiswa $mahasiswa, MbkmProgram $program): MbkmPendaftar
    {
        if ($program->status !== 'buka') {
            throw ValidationException::withMessages(['mbkm' => 'Program MBKM ini sedang ditutup.']);
        }

        if ($mahasiswa->status !== 'aktif') {
            throw ValidationException::withMessages(['mbkm' => 'Hanya mahasiswa aktif yang dapat mendaftar MBKM.']);
        }

        if ($program->sisaKuota() <= 0) {
            throw ValidationException::withMessages(['mbkm' => 'Kuota program MBKM sudah penuh.']);
        }

        if (MbkmPendaftar::where('program_id', $program->id)->where('mahasiswa_id', $mahasiswa->id)->exists()) {
            throw ValidationException::withMessages(['mbkm' => 'Anda sudah pernah mendaftar program ini.']);
        }

        return MbkmPendaftar::create([
            'program_id' => $program->id,
            'mahasiswa_id' => $mahasiswa->id,
            'tanggal_daftar' => now()->toDateString(),
            'status' => 'diajukan',
        ]);
    }

    public function terima(MbkmPendaftar $pendaftar, User $admin, ?int $dosenPembimbingId = null): MbkmPendaftar
    {
        if ($pendaftar->status !== 'diajukan') {
            throw ValidationException::withMessages(['mbkm' => 'Hanya pendaftar berstatus diajukan yang dapat diterima.']);
        }

        $pendaftar->update([
            'status' => 'diterima',
            'dosen_pembimbing_id' => $dosenPembimbingId ?: $pendaftar->dosen_pembimbing_id,
            'token_verifikasi' => $pendaftar->token_verifikasi ?? $this->tokenUnik(),
        ]);

        return $pendaftar->fresh();
    }

    public function tolak(MbkmPendaftar $pendaftar, string $catatan): MbkmPendaftar
    {
        if (! in_array($pendaftar->status, ['diajukan', 'diterima'], true)) {
            throw ValidationException::withMessages(['mbkm' => 'Pendaftar ini tidak dapat ditolak pada status '.$pendaftar->label_status.'.']);
        }

        $pendaftar->update([
            'status' => 'ditolak',
            'catatan' => trim($catatan),
        ]);

        return $pendaftar->fresh();
    }

    public function mulai(MbkmPendaftar $pendaftar): MbkmPendaftar
    {
        if ($pendaftar->status !== 'diterima') {
            throw ValidationException::withMessages(['mbkm' => 'Hanya pendaftar berstatus diterima yang dapat mulai berjalan.']);
        }

        $pendaftar->update(['status' => 'berjalan']);

        return $pendaftar->fresh();
    }

    public function selesai(MbkmPendaftar $pendaftar): MbkmPendaftar
    {
        if (! in_array($pendaftar->status, ['berjalan', 'diterima'], true)) {
            throw ValidationException::withMessages(['mbkm' => 'Hanya pendaftar berjalan yang dapat ditandai selesai.']);
        }

        $pendaftar->update(['status' => 'selesai']);

        return $pendaftar->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function tambahAktivitas(MbkmPendaftar $pendaftar, array $data): MbkmAktivitas
    {
        if ($pendaftar->status !== 'berjalan') {
            throw ValidationException::withMessages(['aktivitas' => 'Aktivitas hanya dapat diisi saat pendaftaran berstatus berjalan.']);
        }

        $file = $data['file_bukti'] ?? null;
        $path = null;
        if ($file instanceof UploadedFile) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($file, 'mbkm', now()->year);
                $path = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
            } else {
                $path = $file->store('mbkm', 'unggahan');
            }
        }

        return $pendaftar->aktivitas()->create([
            'tanggal' => $data['tanggal'],
            'judul' => trim($data['judul']),
            'deskripsi' => isset($data['deskripsi']) ? trim((string) $data['deskripsi']) : null,
            'file_bukti' => $path,
        ]);
    }

    public function catatCatatanDosen(MbkmAktivitas $aktivitas, string $catatan): MbkmAktivitas
    {
        $aktivitas->update(['catatan_dosen' => trim($catatan)]);

        return $aktivitas->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function tambahKonversi(MbkmPendaftar $pendaftar, array $data): MbkmKonversi
    {
        if (! in_array($pendaftar->status, ['diterima', 'berjalan', 'selesai'], true)) {
            throw ValidationException::withMessages(['konversi' => 'Konversi hanya untuk peserta MBKM yang sudah diterima.']);
        }

        $pendaftar->loadMissing(['mahasiswa', 'program', 'konversi']);

        $sudahAda = $pendaftar->konversi()
            ->where('mata_kuliah_id', $data['mata_kuliah_id'])
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages(['konversi' => 'Mata kuliah ini sudah ada pada daftar konversi.']);
        }

        $nilai = isset($data['nilai_angka']) && $data['nilai_angka'] !== null && $data['nilai_angka'] !== ''
            ? (float) $data['nilai_angka']
            : null;

        $mataKuliah = MataKuliah::findOrFail($data['mata_kuliah_id']);

        if ((int) $mataKuliah->prodi_id !== (int) $pendaftar->mahasiswa->prodi_id) {
            throw ValidationException::withMessages(['konversi' => 'Mata kuliah harus dari program studi mahasiswa.']);
        }

        return $pendaftar->konversi()->create([
            'mata_kuliah_id' => $mataKuliah->id,
            'kelas_id' => $data['kelas_id'] ?? null,
            'sks' => (int) ($data['sks'] ?? $mataKuliah->sks),
            'nilai_angka' => $nilai,
            'nilai_huruf' => $nilai !== null ? $this->penilaian->hurufMutu($nilai)?->huruf : null,
            'status' => 'diajukan',
        ]);
    }

    public function nilaiKonversi(MbkmKonversi $konversi, float $nilaiAngka): MbkmKonversi
    {
        if ($konversi->status !== 'diajukan') {
            throw ValidationException::withMessages(['konversi' => 'Nilai hanya dapat diisi untuk konversi berstatus diajukan.']);
        }

        $konversi->update([
            'nilai_angka' => $nilaiAngka,
            'nilai_huruf' => $this->penilaian->hurufMutu($nilaiAngka)?->huruf,
        ]);

        return $konversi->fresh();
    }

    public function sahkanKonversi(MbkmKonversi $konversi, User $admin): MbkmKonversi
    {
        if ($konversi->status !== 'diajukan') {
            throw ValidationException::withMessages(['konversi' => 'Hanya konversi berstatus diajukan yang dapat disahkan.']);
        }

        if ($konversi->nilai_huruf === null) {
            throw ValidationException::withMessages(['konversi' => 'Dosen pembimbing harus mengisi nilai sebelum konversi disahkan.']);
        }

        $konversi->update([
            'status' => 'disetujui',
            'disahkan_oleh_id' => $admin->id,
            'disahkan_at' => now(),
        ]);

        $pendaftar = $konversi->pendaftar;

        if ($pendaftar !== null && in_array($pendaftar->status, ['diterima', 'berjalan'], true)) {
            $pendaftar->update(['status' => 'selesai']);
        }

        return $konversi->fresh();
    }

    public function tolakKonversi(MbkmKonversi $konversi): MbkmKonversi
    {
        if ($konversi->status !== 'diajukan') {
            throw ValidationException::withMessages(['konversi' => 'Hanya konversi berstatus diajukan yang dapat ditolak.']);
        }

        $konversi->update(['status' => 'ditolak']);

        return $konversi->fresh();
    }

    public function tokenUnik(): string
    {
        do {
            $token = Str::random(48);
        } while (MbkmPendaftar::where('token_verifikasi', $token)->exists());

        return $token;
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, status:string|null}  $filter
     * @return array<int, array<string, mixed>>
     */
    public function barisLaporan(array $filter): array
    {
        $daftar = MbkmPendaftar::query()
            ->with(['mahasiswa.prodi', 'program.tahunAkademik', 'dosenPembimbing', 'konversi.mataKuliah'])
            ->when($filter['prodi_id'] !== null, fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $filter['prodi_id']),
            ))
            ->when($filter['tahun_akademik_id'] !== null, fn ($query) => $query->whereHas(
                'program',
                fn ($sub) => $sub->where('tahun_akademik_id', $filter['tahun_akademik_id']),
            ))
            ->when($filter['status'] !== null, fn ($query) => $query->where('status', $filter['status']))
            ->orderByDesc('id')
            ->get();

        $baris = [];

        foreach ($daftar as $item) {
            $konversi = $item->konversi;

            if ($konversi->isEmpty()) {
                $baris[] = $this->barisLaporanItem($item, null);

                continue;
            }

            foreach ($konversi as $konversiItem) {
                $baris[] = $this->barisLaporanItem($item, $konversiItem);
            }
        }

        return $baris;
    }

    /**
     * @return array<string, mixed>
     */
    private function barisLaporanItem(MbkmPendaftar $item, ?MbkmKonversi $konversi): array
    {
        return [
            'nim' => $item->mahasiswa?->nim ?? '-',
            'nama' => $item->mahasiswa?->nama ?? '-',
            'prodi' => $item->mahasiswa?->prodi?->nama ?? '-',
            'program' => $item->program?->nama ?? '-',
            'jenis' => $item->program?->label_jenis ?? '-',
            'mitra' => $item->program?->mitra ?? '-',
            'tahun' => $item->program?->tahunAkademik?->label ?? '-',
            'status' => $item->label_status,
            'dosen' => $item->dosenPembimbing?->nama ?? '-',
            'mata_kuliah' => $konversi?->mataKuliah ? $konversi->mataKuliah->kode.' - '.$konversi->mataKuliah->nama : '-',
            'sks' => $konversi?->sks ?? 0,
            'nilai_angka' => $konversi?->nilai_angka !== null ? (float) $konversi->nilai_angka : '-',
            'nilai_huruf' => $konversi?->nilai_huruf ?? '-',
            'status_konversi' => $konversi?->label_status ?? '-',
        ];
    }
}
