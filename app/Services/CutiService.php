<?php

namespace App\Services;

use App\Models\Cuti;
use App\Models\Pegawai;
use App\Models\SaldoCuti;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CutiService
{
    public function hitungHari(CarbonInterface $mulai, CarbonInterface $selesai): int
    {
        if ($selesai->lt($mulai)) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);
        }

        return (int) $mulai->diffInDays($selesai) + 1;
    }

    public function adalahAtasanAtauKaprodi(Cuti $cuti, User $pengguna): bool
    {
        $pegawai = $cuti->pegawai;

        if ($pegawai === null) {
            return false;
        }

        if ($this->adalahPemohon($cuti, $pengguna)) {
            return false;
        }

        if ($pengguna->pegawai_id !== null && $pegawai->atasan_id !== null && $pengguna->pegawai_id === $pegawai->atasan_id) {
            return true;
        }

        return $pengguna->isOperatorProdi()
            && $pengguna->prodi_id !== null
            && $pengguna->prodi_id === $pegawai->prodi_id;
    }

    public function rekomendasi(Cuti $cuti, User $pengguna, ?string $catatan = null): void
    {
        if ($cuti->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'cuti' => 'Hanya pengajuan berstatus diajukan yang dapat diberi rekomendasi.',
            ]);
        }

        if (! $this->adalahAtasanAtauKaprodi($cuti, $pengguna)) {
            throw ValidationException::withMessages([
                'cuti' => 'Hanya atasan langsung atau kaprodi yang dapat memberi rekomendasi cuti ini.',
            ]);
        }

        $cuti->update([
            'status' => 'direkomendasikan',
            'direkomendasikan_oleh_id' => $pengguna->id,
            'direkomendasikan_at' => now(),
            'catatan_rekomendasi' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
        ]);
    }

    public function setujui(Cuti $cuti, User $penyetuju): void
    {
        $this->pastikanBolehDiputuskan($cuti, $penyetuju, 'disetujui');

        DB::transaction(function () use ($cuti, $penyetuju) {
            if ($cuti->jenisCuti?->butuh_saldo) {
                $saldo = SaldoCuti::query()
                    ->where('pegawai_id', $cuti->pegawai_id)
                    ->where('tahun', $cuti->tahun)
                    ->lockForUpdate()
                    ->first();

                if ($saldo === null) {
                    $saldo = SaldoCuti::create([
                        'pegawai_id' => $cuti->pegawai_id,
                        'tahun' => $cuti->tahun,
                        'saldo_awal' => 12,
                        'terpakai' => 0,
                    ]);
                }

                if ($saldo->sisa < $cuti->jumlah_hari) {
                    throw ValidationException::withMessages([
                        'cuti' => 'Saldo cuti tidak cukup. Sisa '.$saldo->sisa.' hari, pengajuan '
                            .$cuti->jumlah_hari.' hari.',
                    ]);
                }

                $saldo->increment('terpakai', $cuti->jumlah_hari);
            }

            $cuti->update([
                'status' => 'disetujui',
                'disetujui_oleh_id' => $penyetuju->id,
                'disetujui_at' => now(),
                'alasan_penolakan' => null,
            ]);
        });
    }

    public function tolak(Cuti $cuti, User $penyetuju, string $alasan): void
    {
        $this->pastikanBolehDiputuskan($cuti, $penyetuju, 'ditolak');

        $cuti->update([
            'status' => 'ditolak',
            'disetujui_oleh_id' => $penyetuju->id,
            'disetujui_at' => now(),
            'alasan_penolakan' => $alasan,
        ]);
    }

    public function pegawaiUntuk(User $pengguna): ?Pegawai
    {
        return Pegawai::query()
            ->when($pengguna->pegawai_id !== null, fn ($query) => $query->whereKey($pengguna->pegawai_id))
            ->when($pengguna->pegawai_id === null, fn ($query) => $query->whereRaw('1 = 0'))
            ->first();
    }

    private function adalahPemohon(Cuti $cuti, User $pengguna): bool
    {
        $pegawai = $cuti->pegawai;

        if ($pegawai === null) {
            return false;
        }

        if ($pegawai->user_id !== null && $pegawai->user_id === $pengguna->id) {
            return true;
        }

        return $pengguna->pegawai_id !== null && $pengguna->pegawai_id === $pegawai->id;
    }

    private function pastikanBolehDiputuskan(Cuti $cuti, User $penyetuju, string $aksi): void
    {
        if ($this->adalahPemohon($cuti, $penyetuju)) {
            throw ValidationException::withMessages([
                'cuti' => 'Tidak dapat '.$aksi.' pengajuan cuti sendiri.',
            ]);
        }

        if (! in_array($cuti->status, ['diajukan', 'direkomendasikan'], true)) {
            throw ValidationException::withMessages([
                'cuti' => $aksi === 'disetujui'
                    ? 'Hanya pengajuan berstatus diajukan atau direkomendasikan yang dapat disetujui.'
                    : 'Hanya pengajuan berstatus diajukan atau direkomendasikan yang dapat ditolak.',
            ]);
        }

        if ($cuti->status === 'diajukan' && $cuti->pegawai?->atasan_id !== null) {
            throw ValidationException::withMessages([
                'cuti' => 'Pengajuan masih menunggu rekomendasi atasan langsung/kaprodi.',
            ]);
        }
    }
}
