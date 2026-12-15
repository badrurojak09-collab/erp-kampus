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

    public function setujui(Cuti $cuti, User $penyetuju): void
    {
        if ($cuti->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'cuti' => 'Hanya pengajuan berstatus diajukan yang dapat disetujui.',
            ]);
        }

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
        if ($cuti->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'cuti' => 'Hanya pengajuan berstatus diajukan yang dapat ditolak.',
            ]);
        }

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
}
