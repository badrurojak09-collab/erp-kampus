<?php

namespace App\Services;

use App\Models\Surat;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PenomoranSuratService
{
    /**
     * Nomor urut berikutnya untuk jenis surat dan tahun tertentu.
     *
     * @return array{nomor_urut: int, nomor_surat: string}
     */
    public function nomorBerikutnya(string $kodeSurat, int $tahun): array
    {
        $kodeSurat = strtoupper($kodeSurat);

        $terakhir = Surat::query()
            ->where('jenis', 'keluar')
            ->where('kode_surat', $kodeSurat)
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->orderByDesc('nomor_urut')
            ->first();

        $urut = ($terakhir?->nomor_urut ?? 0) + 1;

        return [
            'nomor_urut' => $urut,
            'nomor_surat' => sprintf('%03d/%s/%d', $urut, $kodeSurat, $tahun),
        ];
    }

    /**
     * Simpan surat keluar dengan nomor otomatis berurutan.
     *
     * @param  array<string, mixed>  $data
     */
    public function buatSuratKeluar(array $data, ?User $pembuat = null): Surat
    {
        return DB::transaction(function () use ($data, $pembuat) {
            $tanggal = Carbon::parse($data['tanggal']);
            $tahun = (int) $tanggal->year;
            $nomor = $this->nomorBerikutnya($data['kode_surat'], $tahun);

            return Surat::create(array_merge($data, [
                'jenis' => 'keluar',
                'tahun' => $tahun,
                'nomor_urut' => $nomor['nomor_urut'],
                'nomor_surat' => $nomor['nomor_surat'],
                'user_id' => $pembuat?->id,
                'sumber' => $data['sumber'] ?? 'admin',
                'versi' => $data['versi'] ?? 1,
                'diterbitkan_at' => $data['diterbitkan_at'] ?? now(),
                'token_verifikasi' => $data['token_verifikasi'] ?? $this->tokenUnik(),
            ]));
        });
    }

    public function tokenUnik(): string
    {
        do {
            $token = Str::random(48);
        } while (Surat::withTrashed()->where('token_verifikasi', $token)->exists());

        return $token;
    }

    /**
     * Tahun surat dari tanggal, dipakai untuk validasi.
     */
    public function tahunDari(CarbonInterface|string $tanggal): int
    {
        return (int) Carbon::parse($tanggal)->year;
    }
}
