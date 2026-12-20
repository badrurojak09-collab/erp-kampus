<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\RevisiNilai;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NilaiService
{
    public function __construct(
        private readonly KalenderProsesService $kalender,
    ) {}

    public function semuaNilaiTerisi(Kelas $kelas): bool
    {
        $mahasiswa = $kelas->mahasiswaTerdaftar();

        if ($mahasiswa->isEmpty()) {
            return false;
        }

        $komponenIds = $kelas->komponenNilai()->pluck('id');

        if ($komponenIds->isEmpty()) {
            return false;
        }

        $jumlah = Nilai::query()
            ->whereIn('komponen_nilai_id', $komponenIds)
            ->whereIn('mahasiswa_id', $mahasiswa->pluck('id'))
            ->whereNotNull('nilai')
            ->count();

        return $jumlah >= $mahasiswa->count() * $komponenIds->count();
    }

    /**
     * Nilai hanya bisa diubah saat belum terkunci dan di dalam masa input nilai.
     * Admin akademik boleh override di luar masa input dengan alasan yang dicatat.
     */
    public function pastikanBolehUbah(Kelas $kelas, User $aktor, ?string $alasanOverride = null): void
    {
        if ($kelas->status_nilai === 'disahkan') {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai kelas sudah dikunci. Ajukan permintaan revisi nilai untuk mengubahnya.',
            ]);
        }

        $tahunAkademik = $kelas->tahunAkademik;

        if ($tahunAkademik === null) {
            return;
        }

        if ($this->kalender->nilaiTerkunciOtomatis($tahunAkademik)) {
            throw ValidationException::withMessages([
                'nilai' => 'Tanggal pengesahan nilai sudah lewat. Nilai terkunci otomatis dan tidak dapat diubah.',
            ]);
        }

        if ($this->kalender->dalamMasaNilai($tahunAkademik)) {
            return;
        }

        if ($aktor->isAdminAkademik()) {
            if ($alasanOverride === null || trim($alasanOverride) === '') {
                throw ValidationException::withMessages([
                    'alasan_override' => 'Di luar masa input nilai ('.$this->kalender->teksMasaNilai($tahunAkademik).'). Isi alasan override untuk membuka paksa.',
                ]);
            }

            $this->kalender->catatOverride($aktor, 'nilai', $alasanOverride, $kelas->mahasiswaTerdaftar()->first(), $kelas, $tahunAkademik);

            return;
        }

        throw ValidationException::withMessages([
            'nilai' => 'Di luar masa input nilai ('.$this->kalender->teksMasaNilai($tahunAkademik).'). Nilai tidak dapat diubah.',
        ]);
    }

    public function ajukan(Kelas $kelas, User $aktor): void
    {
        if ($kelas->status_nilai !== 'draft') {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai kelas sudah berstatus '.$kelas->label_status_nilai.'.',
            ]);
        }

        $tahunAkademik = $kelas->tahunAkademik;

        if ($tahunAkademik !== null
            && ! $this->kalender->dalamMasaNilai($tahunAkademik)
            && ! $aktor->isAdminAkademik()) {
            throw ValidationException::withMessages([
                'nilai' => 'Di luar masa input nilai ('.$this->kalender->teksMasaNilai($tahunAkademik).'). Nilai tidak dapat diajukan.',
            ]);
        }

        if (! $this->semuaNilaiTerisi($kelas)) {
            throw ValidationException::withMessages([
                'nilai' => 'Lengkapi semua nilai mahasiswa pada setiap komponen sebelum mengajukan.',
            ]);
        }

        $kelas->update([
            'status_nilai' => 'diajukan',
            'nilai_diajukan_at' => now(),
        ]);
    }

    public function sahkan(Kelas $kelas, User $aktor): void
    {
        if ($kelas->status_nilai === 'disahkan') {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai kelas sudah disahkan dan terkunci.',
            ]);
        }

        if ($kelas->status_nilai !== 'diajukan') {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai belum diajukan oleh dosen pengampu.',
            ]);
        }

        if (! $this->semuaNilaiTerisi($kelas)) {
            throw ValidationException::withMessages([
                'nilai' => 'Masih ada nilai yang kosong. Minta dosen melengkapi nilai sebelum disahkan.',
            ]);
        }

        $kelas->update([
            'status_nilai' => 'disahkan',
            'nilai_disahkan_at' => now(),
            'nilai_disahkan_oleh_id' => $aktor->id,
        ]);
    }

    public function terkunci(Kelas $kelas): bool
    {
        if ($kelas->status_nilai === 'disahkan') {
            return true;
        }

        return $kelas->tahunAkademik !== null
            && $this->kalender->nilaiTerkunciOtomatis($kelas->tahunAkademik);
    }

    public function ajukanRevisi(Nilai $nilai, User $pemohon, float $nilaiBaru, string $alasan): RevisiNilai
    {
        $nilai->loadMissing('komponenNilai.kelas.tahunAkademik');
        $kelas = $nilai->komponenNilai?->kelas;

        if ($kelas === null) {
            throw ValidationException::withMessages([
                'revisi' => 'Komponen nilai tidak terhubung ke kelas.',
            ]);
        }

        if (! $this->terkunci($kelas)) {
            throw ValidationException::withMessages([
                'revisi' => 'Revisi hanya untuk nilai kelas yang sudah terkunci atau disahkan.',
            ]);
        }

        if (abs($nilaiBaru - (float) $nilai->nilai) < 0.001) {
            throw ValidationException::withMessages([
                'nilai_baru' => 'Nilai baru harus berbeda dari nilai lama ('.$nilai->nilai.').',
            ]);
        }

        $masihMenunggu = RevisiNilai::query()
            ->where('nilai_id', $nilai->id)
            ->where('status', 'diajukan')
            ->exists();

        if ($masihMenunggu) {
            throw ValidationException::withMessages([
                'revisi' => 'Masih ada permintaan revisi yang menunggu persetujuan untuk nilai ini.',
            ]);
        }

        return RevisiNilai::create([
            'nilai_id' => $nilai->id,
            'nilai_lama' => $nilai->nilai,
            'nilai_baru' => $nilaiBaru,
            'alasan' => trim($alasan),
            'diminta_oleh_id' => $pemohon->id,
            'status' => 'diajukan',
        ]);
    }

    public function setujuiRevisi(RevisiNilai $revisi, User $penyetuju): void
    {
        if ($revisi->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'revisi' => 'Hanya revisi berstatus menunggu persetujuan yang dapat disetujui.',
            ]);
        }

        DB::transaction(function () use ($revisi, $penyetuju): void {
            $revisi->nilai?->update(['nilai' => $revisi->nilai_baru]);

            $revisi->update([
                'status' => 'disetujui',
                'disetujui_oleh_id' => $penyetuju->id,
                'diproses_at' => now(),
            ]);
        });
    }

    public function tolakRevisi(RevisiNilai $revisi, User $penyetuju, string $catatan): void
    {
        if ($revisi->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'revisi' => 'Hanya revisi berstatus menunggu persetujuan yang dapat ditolak.',
            ]);
        }

        $revisi->update([
            'status' => 'ditolak',
            'disetujui_oleh_id' => $penyetuju->id,
            'catatan' => trim($catatan),
            'diproses_at' => now(),
        ]);
    }
}
