<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Skripsi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Models\Yudisium;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class YudisiumService
{
    public function __construct(
        private readonly PenilaianService $penilaian,
        private readonly KeuanganService $keuangan,
    ) {}

    /**
     * Checklist validasi yudisium seorang mahasiswa.
     *
     * @return array{lulus: bool, items: array<int, array{kunci: string, label: string, lulus: bool, keterangan: string}>}
     */
    public function validasi(Mahasiswa $mahasiswa): array
    {
        $rekap = $this->penilaian->rekap($mahasiswa);
        $semuaItem = collect($rekap)->flatMap(fn (array $semester) => collect($semester['items'])->map(
            fn (array $item) => array_merge($item, ['tahun' => $semester['tahun_akademik']]),
        ));

        $jumlahItem = $semuaItem->count();
        $belumAdaNilai = $semuaItem->filter(fn (array $item) => $item['huruf'] === null)->count();
        $jumlahE = $semuaItem->filter(fn (array $item) => $item['huruf'] === 'E')->count();
        $sksLulus = $this->penilaian->sksLulus($mahasiswa);
        $sksMinimal = (int) config('siakad.sks_kelulusan', 144);
        $skripsiSelesai = Skripsi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'selesai')
            ->exists();
        $tunggakan = $this->keuangan->totalTunggakan($mahasiswa);

        $items = [
            [
                'kunci' => 'nilai_lengkap',
                'label' => 'Semua nilai mata kuliah sudah masuk',
                'lulus' => $jumlahItem > 0 && $belumAdaNilai === 0,
                'keterangan' => $jumlahItem === 0
                    ? 'Belum ada nilai mata kuliah yang sah.'
                    : ($belumAdaNilai === 0 ? 'Semua '.$jumlahItem.' nilai sudah sah.' : $belumAdaNilai.' nilai belum masuk.'),
            ],
            [
                'kunci' => 'tanpa_e',
                'label' => 'Tidak ada nilai E',
                'lulus' => $jumlahItem > 0 && $jumlahE === 0,
                'keterangan' => $jumlahE === 0 ? 'Tidak ada nilai E.' : 'Terdapat '.$jumlahE.' nilai E.',
            ],
            [
                'kunci' => 'sks',
                'label' => 'Total SKS memenuhi syarat kelulusan (minimal '.$sksMinimal.' SKS)',
                'lulus' => $sksLulus >= $sksMinimal,
                'keterangan' => 'SKS lulus saat ini '.$sksLulus.' dari minimal '.$sksMinimal.'.',
            ],
            [
                'kunci' => 'skripsi',
                'label' => 'Skripsi berstatus selesai',
                'lulus' => $skripsiSelesai,
                'keterangan' => $skripsiSelesai ? 'Skripsi sudah selesai.' : 'Skripsi belum selesai.',
            ],
            [
                'kunci' => 'keuangan',
                'label' => 'Tidak ada tunggakan keuangan',
                'lulus' => $tunggakan <= 0,
                'keterangan' => $tunggakan <= 0
                    ? 'Tidak ada tunggakan.'
                    : 'Masih ada tunggakan Rp '.number_format($tunggakan, 0, ',', '.').'.',
            ],
        ];

        return [
            'lulus' => collect($items)->every(fn (array $item) => $item['lulus']),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function ajukan(Mahasiswa $mahasiswa, User $pengguna, array $data): Yudisium
    {
        $aktif = Yudisium::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('status', ['diajukan', 'validasi', 'siap', 'lulus_yudisium'])
            ->exists();

        if ($aktif) {
            throw ValidationException::withMessages([
                'yudisium' => 'Masih ada pengajuan yudisium yang aktif.',
            ]);
        }

        $hasil = $this->validasi($mahasiswa);

        if (! $hasil['lulus']) {
            $gagal = collect($hasil['items'])->filter(fn (array $item) => ! $item['lulus'])
                ->map(fn (array $item) => $item['label'].' ('.$item['keterangan'].')')
                ->implode('; ');

            throw ValidationException::withMessages([
                'yudisium' => 'Belum memenuhi syarat yudisium: '.$gagal,
            ]);
        }

        $tahunAkademik = TahunAkademik::findOrFail($data['tahun_akademik_id']);
        $file = $data['file_syarat'] ?? null;
        $path = $file ? $file->store('yudisium', 'unggahan') : null;

        return Yudisium::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'periode' => trim($data['periode']),
            'tanggal_daftar' => now()->toDateString(),
            'status' => 'diajukan',
            'ipk' => $this->penilaian->ipk($mahasiswa),
            'total_sks' => $this->penilaian->sksLulus($mahasiswa),
            'catatan' => $data['catatan'] ?? null,
            'file_syarat' => $path,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function putuskan(Yudisium $yudisium, User $admin, array $data): Yudisium
    {
        $status = $data['status'];

        if (! array_key_exists($status, Yudisium::STATUS)) {
            throw ValidationException::withMessages(['status' => 'Status yudisium tidak dikenal.']);
        }

        if ($status === 'lulus_yudisium') {
            return $this->luluskan($yudisium, $admin, $data);
        }

        if ($yudisium->status === 'lulus_yudisium') {
            throw ValidationException::withMessages([
                'status' => 'Yudisium yang sudah lulus tidak dapat diubah kecuali data ijazah.',
            ]);
        }

        $yudisium->update([
            'status' => $status,
            'catatan' => $data['catatan'] ?? $yudisium->catatan,
            'diproses_oleh_id' => $admin->id,
        ]);

        return $yudisium->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function luluskan(Yudisium $yudisium, User $admin, array $data): Yudisium
    {
        $mahasiswa = $yudisium->mahasiswa;
        $hasil = $this->validasi($mahasiswa);

        if (! $hasil['lulus']) {
            throw ValidationException::withMessages([
                'status' => 'Mahasiswa belum memenuhi syarat yudisium.',
            ]);
        }

        return DB::transaction(function () use ($yudisium, $admin, $data, $mahasiswa) {
            $gelar = isset($data['gelar']) && trim((string) $data['gelar']) !== ''
                ? trim($data['gelar'])
                : ($yudisium->gelar ?: $this->penilaian->predikat($this->penilaian->ipk($mahasiswa)));

            $yudisium->update([
                'status' => 'lulus_yudisium',
                'tanggal_yudisium' => $data['tanggal_yudisium'] ?? now()->toDateString(),
                'nomor_ijazah' => $data['nomor_ijazah'] ?? $yudisium->nomor_ijazah,
                'tanggal_ijazah' => $data['tanggal_ijazah'] ?? $yudisium->tanggal_ijazah ?? now()->toDateString(),
                'gelar' => $gelar,
                'nomor_sk' => $data['nomor_sk'] ?? $yudisium->nomor_sk,
                'catatan' => $data['catatan'] ?? $yudisium->catatan,
                'ipk' => $this->penilaian->ipk($mahasiswa),
                'total_sks' => $this->penilaian->sksLulus($mahasiswa),
                'diproses_oleh_id' => $admin->id,
                'token_verifikasi' => $yudisium->token_verifikasi ?? $this->tokenUnik(),
            ]);

            $mahasiswa->update(['status' => 'lulus']);

            return $yudisium->fresh();
        });
    }

    /**
     * Jalankan validasi untuk semua yudisium yang belum diputus.
     *
     * @return array{valid: int, tidak_valid: int}
     */
    public function validasiMassal(User $admin): array
    {
        $valid = 0;
        $tidakValid = 0;

        Yudisium::query()
            ->whereIn('status', ['diajukan', 'validasi'])
            ->with('mahasiswa')
            ->orderBy('id')
            ->each(function (Yudisium $yudisium) use ($admin, &$valid, &$tidakValid): void {
                if ($yudisium->mahasiswa === null) {
                    $tidakValid++;

                    return;
                }

                $hasil = $this->validasi($yudisium->mahasiswa);

                if ($hasil['lulus']) {
                    $yudisium->update([
                        'status' => 'siap',
                        'ipk' => $this->penilaian->ipk($yudisium->mahasiswa),
                        'total_sks' => $this->penilaian->sksLulus($yudisium->mahasiswa),
                        'diproses_oleh_id' => $admin->id,
                    ]);
                    $valid++;
                } else {
                    $gagal = collect($hasil['items'])->filter(fn (array $item) => ! $item['lulus'])
                        ->pluck('label')->implode('; ');
                    $yudisium->update([
                        'status' => 'ditolak',
                        'catatan' => 'Validasi massal: '.$gagal.'.',
                        'diproses_oleh_id' => $admin->id,
                    ]);
                    $tidakValid++;
                }
            });

        return ['valid' => $valid, 'tidak_valid' => $tidakValid];
    }

    /**
     * @return array<string, mixed>
     */
    public function dataCetak(Yudisium $yudisium, QrCodeService $qr): array
    {
        $yudisium->load(['mahasiswa.prodi.fakultas', 'tahunAkademik']);
        $mahasiswa = $yudisium->mahasiswa;
        $url = $yudisium->token_verifikasi ? route('yudisium.verifikasi', $yudisium->token_verifikasi) : null;

        return [
            'yudisium' => $yudisium,
            'mahasiswa' => $mahasiswa,
            'rekap' => $mahasiswa ? $this->penilaian->rekap($mahasiswa) : [],
            'ipk' => $this->penilaian->ipk($mahasiswa),
            'sksLulus' => $this->penilaian->sksLulus($mahasiswa),
            'predikat' => $this->penilaian->predikat($this->penilaian->ipk($mahasiswa)),
            'verifikasiUrl' => $url,
            'qrDataUri' => $url ? $qr->dataUri($url) : null,
        ];
    }

    public function tokenUnik(): string
    {
        do {
            $token = Str::random(48);
        } while (Yudisium::where('token_verifikasi', $token)->exists());

        return $token;
    }
}
