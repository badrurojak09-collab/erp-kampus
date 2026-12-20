<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Wisuda;
use App\Models\WisudaPeserta;
use App\Models\Yudisium;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WisudaService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function daftar(Wisuda $wisuda, Mahasiswa $mahasiswa, array $data): WisudaPeserta
    {
        $lulusYudisium = Yudisium::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'lulus_yudisium')
            ->exists();

        if (! $lulusYudisium) {
            throw ValidationException::withMessages([
                'wisuda' => 'Pendaftaran wisuda hanya untuk mahasiswa berstatus lulus yudisium.',
            ]);
        }

        $sudahAda = WisudaPeserta::query()
            ->where('wisuda_id', $wisuda->id)
            ->where('mahasiswa_id', $mahasiswa->id)
            ->first();

        if ($sudahAda !== null && $sudahAda->status !== 'dibatalkan') {
            throw ValidationException::withMessages([
                'wisuda' => 'Anda sudah terdaftar pada periode wisuda ini.',
            ]);
        }

        return DB::transaction(function () use ($wisuda, $mahasiswa, $data, $sudahAda) {
            /** @var Wisuda $terkunci */
            $terkunci = Wisuda::query()->lockForUpdate()->findOrFail($wisuda->id);
            $terpakai = WisudaPeserta::query()
                ->where('wisuda_id', $terkunci->id)
                ->where('status', '!=', 'dibatalkan')
                ->when($sudahAda !== null, fn ($query) => $query->whereKeyNot($sudahAda->id))
                ->count();

            if ($terpakai >= $terkunci->kuota) {
                throw ValidationException::withMessages([
                    'wisuda' => 'Kuota wisuda sudah penuh.',
                ]);
            }

            $dataPeserta = [
                'tanggal_daftar' => now()->toDateString(),
                'status' => 'terdaftar',
                'jumlah_tamu' => (int) ($data['jumlah_tamu'] ?? 0),
                'catatan' => $data['catatan'] ?? null,
            ];

            if ($sudahAda !== null) {
                $sudahAda->update($dataPeserta);

                return $sudahAda->fresh();
            }

            return WisudaPeserta::create(array_merge($dataPeserta, [
                'wisuda_id' => $terkunci->id,
                'mahasiswa_id' => $mahasiswa->id,
            ]));
        });
    }

    public function batalkan(WisudaPeserta $peserta, ?string $catatan = null): WisudaPeserta
    {
        if ($peserta->status === 'hadir') {
            throw ValidationException::withMessages([
                'peserta' => 'Peserta yang sudah hadir tidak dapat dibatalkan.',
            ]);
        }

        $peserta->update([
            'status' => 'dibatalkan',
            'catatan' => $catatan ?? $peserta->catatan,
        ]);

        return $peserta->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbaruiPeserta(WisudaPeserta $peserta, array $data): WisudaPeserta
    {
        $status = $data['status'];

        if (! array_key_exists($status, WisudaPeserta::STATUS)) {
            throw ValidationException::withMessages(['status' => 'Status peserta tidak dikenal.']);
        }

        if ($peserta->status === 'dibatalkan' && ! in_array($status, ['terdaftar', 'dibatalkan'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Peserta yang dibatalkan hanya dapat diaktifkan kembali menjadi terdaftar.',
            ]);
        }

        if ($peserta->status === 'dibatalkan' && $status === 'terdaftar') {
            $wisuda = $peserta->wisuda;
            $terpakai = WisudaPeserta::query()
                ->where('wisuda_id', $peserta->wisuda_id)
                ->where('status', '!=', 'dibatalkan')
                ->whereKeyNot($peserta->id)
                ->count();

            if ($terpakai >= $wisuda->kuota) {
                throw ValidationException::withMessages(['status' => 'Kuota wisuda sudah penuh.']);
            }
        }

        $peserta->update([
            'status' => $status,
            'jumlah_tamu' => (int) ($data['jumlah_tamu'] ?? $peserta->jumlah_tamu),
            'catatan' => $data['catatan'] ?? $peserta->catatan,
        ]);

        return $peserta->fresh();
    }
}
