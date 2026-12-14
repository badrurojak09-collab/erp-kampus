<?php

namespace App\Rules;

use App\Models\Kelas;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class JadwalKelasTidakBentrok implements ValidationRule
{
    /**
     * @param  string  $jenis  dosen atau ruang
     */
    public function __construct(private readonly string $jenis) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $data = request()->all();

        $hari = $data['hari'] ?? null;
        $jamMulai = $this->normalisasiJam($data['jam_mulai'] ?? null);
        $jamSelesai = $this->normalisasiJam($data['jam_selesai'] ?? null);
        $tahunAkademikId = $data['tahun_akademik_id'] ?? null;
        $kelasId = request()->route('kelas')?->id;

        if (! $hari || ! $jamMulai || ! $jamSelesai || ! $tahunAkademikId) {
            return;
        }

        $query = Kelas::query()
            ->where('tahun_akademik_id', $tahunAkademikId)
            ->where('hari', $hari)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($kelasId, fn ($builder) => $builder->whereKeyNot($kelasId));

        if ($this->jenis === 'dosen') {
            if (empty($data['dosen_id'])) {
                return;
            }

            $query->where('dosen_id', $data['dosen_id']);
        } else {
            if (empty($data['ruang'])) {
                return;
            }

            $query->where('ruang', $data['ruang']);
        }

        $bentrok = $query->with('mataKuliah')->first();

        if ($bentrok === null) {
            return;
        }

        $label = $this->jenis === 'dosen' ? 'Dosen' : 'Ruang';

        $fail($label.' sudah dipakai pada '.$bentrok->jadwal.' oleh kelas '
            .$bentrok->mataKuliah?->nama.' '.$bentrok->kode_kelas.'.');
    }

    private function normalisasiJam(mixed $jam): ?string
    {
        if (! is_string($jam) || $jam === '') {
            return null;
        }

        return strlen($jam) === 5 ? $jam.':00' : $jam;
    }
}
