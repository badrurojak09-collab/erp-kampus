<?php

namespace App\Services;

use App\Models\CutiAkademik;
use App\Models\Mahasiswa;
use App\Models\RiwayatStatusMahasiswa;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CutiAkademikService
{
    /**
     * @param  array{tahun_akademik_id:int|string, tanggal_mulai:string, tanggal_selesai:string, alasan:string, nomor_sk?:string|null, lampiran?:string|null}  $data
     */
    public function ajukan(Mahasiswa $mahasiswa, array $data, User $pengaju): CutiAkademik
    {
        if ($mahasiswa->status !== 'aktif') {
            throw ValidationException::withMessages([
                'cuti' => 'Hanya mahasiswa berstatus aktif yang dapat mengajukan cuti akademik.',
            ]);
        }

        $mulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($data['tanggal_selesai'])->startOfDay();

        if ($selesai->lt($mulai)) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);
        }

        $tahunAkademik = TahunAkademik::findOrFail($data['tahun_akademik_id']);

        $this->pastikanTidakBentrok($mahasiswa, $mulai, $selesai, $tahunAkademik->id);

        return CutiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'semester' => $tahunAkademik->semester,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'alasan' => trim($data['alasan']),
            'nomor_sk' => $data['nomor_sk'] ?? null,
            'lampiran' => $data['lampiran'] ?? null,
            'lampiran_drive_id' => $data['lampiran_drive_id'] ?? null,
            'lampiran_drive_url' => $data['lampiran_drive_url'] ?? null,
            'status' => 'diajukan',
            'diajukan_oleh_id' => $pengaju->id,
        ]);
    }

    public function setujui(CutiAkademik $cuti, User $admin): void
    {
        if ($cuti->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'cuti' => 'Hanya pengajuan cuti berstatus diajukan yang dapat disetujui.',
            ]);
        }

        $this->pastikanTidakBentrok(
            $cuti->mahasiswa,
            $cuti->tanggal_mulai->copy()->startOfDay(),
            $cuti->tanggal_selesai->copy()->startOfDay(),
            $cuti->tahun_akademik_id,
            $cuti->id,
        );

        DB::transaction(function () use ($cuti, $admin): void {
            $cuti->update([
                'status' => 'disetujui',
                'diproses_oleh_id' => $admin->id,
                'diproses_at' => now(),
                'alasan_penolakan' => null,
            ]);

            $mahasiswa = $cuti->mahasiswa;
            $mahasiswa->update(['status' => 'cuti']);

            $this->lengkapiRiwayat($mahasiswa, 'cuti', [
                'tanggal_mulai' => $cuti->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $cuti->tanggal_selesai->toDateString(),
                'alasan' => $cuti->alasan,
                'nomor_sk' => $cuti->nomor_sk,
                'lampiran' => $cuti->lampiran,
                'user_id' => $admin->id,
            ]);
        });
    }

    public function tolak(CutiAkademik $cuti, User $admin, string $alasan): void
    {
        if ($cuti->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'cuti' => 'Hanya pengajuan cuti berstatus diajukan yang dapat ditolak.',
            ]);
        }

        $cuti->update([
            'status' => 'ditolak',
            'diproses_oleh_id' => $admin->id,
            'diproses_at' => now(),
            'alasan_penolakan' => trim($alasan),
        ]);
    }

    public function aktifKembali(CutiAkademik $cuti, User $admin): void
    {
        if ($cuti->status !== 'disetujui') {
            throw ValidationException::withMessages([
                'cuti' => 'Hanya cuti yang sudah disetujui yang dapat diakhiri dengan aktif kembali.',
            ]);
        }

        DB::transaction(function () use ($cuti, $admin): void {
            $cuti->update([
                'status' => 'selesai',
                'aktif_kembali_at' => now(),
                'diproses_oleh_id' => $admin->id,
                'diproses_at' => now(),
            ]);

            $mahasiswa = $cuti->mahasiswa;
            $mahasiswa->update(['status' => 'aktif']);

            $this->lengkapiRiwayat($mahasiswa, 'aktif', [
                'tanggal_mulai' => now()->toDateString(),
                'alasan' => 'Aktif kembali setelah cuti akademik semester '.($cuti->tahunAkademik?->label ?? '-').'.',
                'nomor_sk' => $cuti->nomor_sk,
                'lampiran' => $cuti->lampiran,
                'user_id' => $admin->id,
            ]);
        });
    }

    public function batalkan(CutiAkademik $cuti, User $aktor, ?string $alasan = null): void
    {
        if (! $cuti->bisaDibatalkan()) {
            throw ValidationException::withMessages([
                'cuti' => 'Cuti dengan status '.$cuti->label_status.' tidak dapat dibatalkan.',
            ]);
        }

        DB::transaction(function () use ($cuti, $aktor, $alasan): void {
            $sebelumnyaDisetujui = $cuti->status === 'disetujui';

            $cuti->update([
                'status' => 'dibatalkan',
                'diproses_oleh_id' => $aktor->id,
                'diproses_at' => now(),
                'alasan_penolakan' => $alasan !== null && trim($alasan) !== '' ? trim($alasan) : $cuti->alasan_penolakan,
            ]);

            if ($sebelumnyaDisetujui) {
                $mahasiswa = $cuti->mahasiswa;

                if ($mahasiswa->status === 'cuti') {
                    $mahasiswa->update(['status' => 'aktif']);

                    $this->lengkapiRiwayat($mahasiswa, 'aktif', [
                        'tanggal_mulai' => now()->toDateString(),
                        'alasan' => 'Aktif kembali karena cuti akademik dibatalkan.',
                        'nomor_sk' => $cuti->nomor_sk,
                        'lampiran' => $cuti->lampiran,
                        'user_id' => $aktor->id,
                    ]);
                }
            }
        });
    }

    private function pastikanTidakBentrok(
        Mahasiswa $mahasiswa,
        Carbon $mulai,
        Carbon $selesai,
        int $tahunAkademikId,
        ?int $abaikanId = null,
    ): void {
        $bentrok = CutiAkademik::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->when($abaikanId !== null, fn ($query) => $query->whereKeyNot($abaikanId))
            ->where(function ($query) use ($mulai, $selesai, $tahunAkademikId): void {
                $query->where('tahun_akademik_id', $tahunAkademikId)
                    ->orWhere(function ($sub) use ($mulai, $selesai): void {
                        $sub->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
                            ->whereDate('tanggal_selesai', '>=', $mulai->toDateString());
                    });
            })
            ->exists();

        if ($bentrok) {
            throw ValidationException::withMessages([
                'cuti' => 'Masih ada pengajuan atau cuti akademik aktif pada periode atau semester tersebut. Selesaikan atau batalkan dulu sebelum mengajukan lagi.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function lengkapiRiwayat(Mahasiswa $mahasiswa, string $status, array $detail): void
    {
        $riwayat = RiwayatStatusMahasiswa::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', $status)
            ->orderByDesc('id')
            ->first();

        if ($riwayat === null) {
            RiwayatStatusMahasiswa::create(array_merge([
                'mahasiswa_id' => $mahasiswa->id,
                'status' => $status,
            ], $detail));

            return;
        }

        $riwayat->update($detail);
    }
}
