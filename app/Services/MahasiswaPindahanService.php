<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\MahasiswaPindahan;
use App\Models\PindahanKonversi;
use App\Models\Prodi;
use App\Models\RiwayatStatusMahasiswa;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class MahasiswaPindahanService
{
    /**
     * Kolom pengajuan yang boleh diisi dari form.
     *
     * @var array<int, string>
     */
    private const KOLOM_FORM = [
        'nama',
        'nik',
        'nisn',
        'jenis_kelamin',
        'tanggal_lahir',
        'no_hp',
        'email',
        'alamat',
        'perguruan_tinggi_asal',
        'prodi_asal',
        'jenjang_asal',
        'nim_asal',
        'semester_asal',
        'ipk_asal',
        'akreditasi_prodi_asal',
        'prodi_id',
        'angkatan',
        'tahun_akademik_id',
        'alasan_pindah',
        'transkrip',
        'surat_pindah',
        'akreditasi',
    ];

    public function __construct(
        private readonly PmbService $pmb,
        private readonly PenomoranSuratService $penomoran,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data, User $aktor, ?MahasiswaPindahan $pindahan = null): MahasiswaPindahan
    {
        $isi = Arr::only($data, self::KOLOM_FORM);

        if ($pindahan === null) {
            $pindahan = MahasiswaPindahan::create(array_merge($isi, [
                'status' => 'draft',
                'diajukan_oleh' => $aktor->id,
                'diajukan_at' => now(),
            ]));

            $this->audit->catat(
                'pindahan.dibuat',
                MahasiswaPindahan::class,
                $pindahan->id,
                null,
                $this->ringkas($pindahan),
            );

            return $pindahan->fresh();
        }

        if (! $pindahan->bisaDiedit()) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan yang sudah disetujui tidak dapat diedit.',
            ]);
        }

        $lama = $this->ringkas($pindahan);
        $pindahan->update($isi);

        $this->audit->catat(
            'pindahan.diubah',
            MahasiswaPindahan::class,
            $pindahan->id,
            $lama,
            $this->ringkas($pindahan->fresh()),
        );

        return $pindahan->fresh();
    }

    public function ajukan(MahasiswaPindahan $pindahan, User $aktor): MahasiswaPindahan
    {
        return DB::transaction(function () use ($pindahan, $aktor): MahasiswaPindahan {
            /** @var MahasiswaPindahan $pindahan */
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($pindahan->id);

            if (! $pindahan->bisaDiajukan()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus draft atau ditolak yang dapat diajukan.',
                ]);
            }

            $pengajuanUlang = $pindahan->status === 'ditolak';
            $lama = [
                'status' => $pindahan->status,
                'alasan_penolakan' => $pindahan->alasan_penolakan,
                'catatan_verifikasi' => $pindahan->catatan_verifikasi,
                'diajukan_oleh' => $pindahan->diajukan_oleh,
                'diajukan_at' => $pindahan->diajukan_at?->toDateTimeString(),
            ];

            $pindahan->update([
                'status' => 'menunggu',
                'diajukan_oleh' => $aktor->id,
                'diajukan_at' => now(),
                'catatan_verifikasi' => null,
                'alasan_penolakan' => null,
                'nomor_sk' => null,
                'tanggal_sk' => null,
                'diverifikasi_oleh' => null,
                'diproses_oleh' => null,
            ]);

            $this->audit->catat(
                $pengajuanUlang ? 'pindahan.diajukan_ulang' : 'pindahan.diajukan',
                MahasiswaPindahan::class,
                $pindahan->id,
                $lama,
                [
                    'status' => 'menunggu',
                    'diajukan_oleh' => $aktor->id,
                    'diajukan_at' => $pindahan->diajukan_at?->toDateTimeString(),
                    'pengajuan_ulang' => $pengajuanUlang,
                ],
            );

            return $pindahan->fresh();
        });
    }

    public function verifikasi(MahasiswaPindahan $pindahan, User $aktor, ?string $catatan = null): MahasiswaPindahan
    {
        return DB::transaction(function () use ($pindahan, $aktor, $catatan): MahasiswaPindahan {
            /** @var MahasiswaPindahan $pindahan */
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($pindahan->id);

            if (! $pindahan->bisaDiverifikasi()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus menunggu yang dapat diverifikasi.',
                ]);
            }

            $catatan = $catatan !== null ? trim($catatan) : null;
            $lama = ['status' => $pindahan->status, 'catatan_verifikasi' => $pindahan->catatan_verifikasi];

            $pindahan->update([
                'status' => 'diverifikasi',
                'catatan_verifikasi' => $catatan !== '' ? $catatan : null,
                'diverifikasi_oleh' => $aktor->id,
            ]);

            $this->audit->catat('pindahan.diverifikasi', MahasiswaPindahan::class, $pindahan->id, $lama, [
                'status' => 'diverifikasi',
                'catatan_verifikasi' => $pindahan->catatan_verifikasi,
                'diverifikasi_oleh' => $aktor->id,
            ]);

            return $pindahan->fresh();
        });
    }

    public function setujui(
        MahasiswaPindahan $pindahan,
        User $aktor,
        ?string $nomorSk = null,
        ?string $tanggalSk = null,
    ): MahasiswaPindahan {
        return DB::transaction(function () use ($pindahan, $aktor, $nomorSk, $tanggalSk): MahasiswaPindahan {
            /** @var MahasiswaPindahan $pindahan */
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($pindahan->id);

            if (! $pindahan->bisaDisetujui()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus menunggu atau diverifikasi yang dapat disetujui.',
                ]);
            }

            if ($pindahan->mahasiswa_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah menghasilkan data mahasiswa.',
                ]);
            }

            $prodi = Prodi::query()->find($pindahan->prodi_id);

            if ($prodi === null) {
                throw ValidationException::withMessages([
                    'prodi_id' => 'Program studi tujuan tidak ditemukan.',
                ]);
            }

            $email = strtolower(trim((string) $pindahan->email));
            $user = User::query()->where('email', $email)->first();

            if ($user !== null && $user->mahasiswa()->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'Email sudah dipakai akun mahasiswa lain.',
                ]);
            }

            if ($user === null) {
                $user = User::create([
                    'name' => $pindahan->nama,
                    'email' => $email,
                    'password' => $pindahan->tanggal_lahir?->format('dmY') ?? '01011990',
                ]);
            }

            Role::findOrCreate('mahasiswa', 'web');

            if (! $user->hasRole('mahasiswa')) {
                $user->assignRole('mahasiswa');
            }

            $nim = $this->pmb->nimBerikutnya($prodi, (int) $pindahan->angkatan);

            $mahasiswa = Mahasiswa::create([
                'nim' => $nim,
                'nama' => $pindahan->nama,
                'nik' => $pindahan->nik,
                'nisn' => $pindahan->nisn,
                'alamat' => $pindahan->alamat,
                'prodi_id' => $prodi->id,
                'angkatan' => (int) $pindahan->angkatan,
                'tanggal_masuk' => today()->toDateString(),
                'jenis_kelamin' => $pindahan->jenis_kelamin,
                'tanggal_lahir' => $pindahan->tanggal_lahir?->toDateString(),
                'no_hp' => $pindahan->no_hp,
                'email' => $email,
                'status' => 'aktif',
                'user_id' => $user->id,
            ]);

            $tanggalSkFinal = $tanggalSk !== null && trim($tanggalSk) !== ''
                ? Carbon::parse($tanggalSk)->toDateString()
                : today()->toDateString();

            $nomorSkFinal = $nomorSk !== null && trim($nomorSk) !== ''
                ? trim($nomorSk)
                : $this->nomorSkOtomatis((int) Carbon::parse($tanggalSkFinal)->year);

            $keteranganAsal = 'Pindahan dari '.$pindahan->perguruan_tinggi_asal
                .' ('.$pindahan->prodi_asal.', NIM asal '.$pindahan->nim_asal.')';

            RiwayatStatusMahasiswa::create([
                'mahasiswa_id' => $mahasiswa->id,
                'status' => 'pindahan',
                'tanggal_mulai' => $tanggalSkFinal,
                'alasan' => $keteranganAsal,
                'nomor_sk' => $nomorSkFinal,
                'user_id' => $aktor->id,
            ]);

            $totalSksDiakui = (int) PindahanKonversi::query()
                ->where('mahasiswa_pindahan_id', $pindahan->id)
                ->where('status', 'disetujui')
                ->sum('sks_diakui');

            $lama = [
                'status' => $pindahan->status,
                'mahasiswa_id' => $pindahan->mahasiswa_id,
                'nomor_sk' => $pindahan->nomor_sk,
                'tanggal_sk' => $pindahan->tanggal_sk?->toDateString(),
                'total_sks_diakui' => $pindahan->total_sks_diakui,
            ];

            $pindahan->update([
                'status' => 'disetujui',
                'mahasiswa_id' => $mahasiswa->id,
                'nomor_sk' => $nomorSkFinal,
                'tanggal_sk' => $tanggalSkFinal,
                'diproses_oleh' => $aktor->id,
                'alasan_penolakan' => null,
                'total_sks_diakui' => $totalSksDiakui,
            ]);

            $this->audit->catat('pindahan.disetujui', MahasiswaPindahan::class, $pindahan->id, $lama, [
                'status' => 'disetujui',
                'mahasiswa_id' => $mahasiswa->id,
                'nim' => $nim,
                'nomor_sk' => $nomorSkFinal,
                'tanggal_sk' => $tanggalSkFinal,
                'perguruan_tinggi_asal' => $pindahan->perguruan_tinggi_asal,
                'nim_asal' => $pindahan->nim_asal,
                'prodi_id' => $pindahan->prodi_id,
                'total_sks_diakui' => $totalSksDiakui,
            ]);

            return $pindahan->fresh(['mahasiswa', 'prodi']);
        });
    }

    public function tolak(MahasiswaPindahan $pindahan, User $aktor, string $alasan): MahasiswaPindahan
    {
        return DB::transaction(function () use ($pindahan, $aktor, $alasan): MahasiswaPindahan {
            /** @var MahasiswaPindahan $pindahan */
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($pindahan->id);

            if (! $pindahan->bisaDitolak()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus menunggu atau diverifikasi yang dapat ditolak.',
                ]);
            }

            $alasan = trim($alasan);

            if ($alasan === '') {
                throw ValidationException::withMessages([
                    'alasan_penolakan' => 'Alasan penolakan wajib diisi.',
                ]);
            }

            $lama = ['status' => $pindahan->status];

            $pindahan->update([
                'status' => 'ditolak',
                'alasan_penolakan' => $alasan,
                'diproses_oleh' => $aktor->id,
            ]);

            $this->audit->catat('pindahan.ditolak', MahasiswaPindahan::class, $pindahan->id, $lama, [
                'status' => 'ditolak',
                'alasan_penolakan' => $alasan,
                'diproses_oleh' => $aktor->id,
            ]);

            return $pindahan->fresh();
        });
    }

    public function hapus(MahasiswaPindahan $pindahan): void
    {
        if (! $pindahan->bisaDihapus()) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan berstatus draft yang dapat dihapus.',
            ]);
        }

        $lama = $this->ringkas($pindahan);

        foreach (['transkrip', 'surat_pindah', 'akreditasi'] as $kolom) {
            $path = $pindahan->{$kolom};

            if ($path && Storage::disk('unggahan')->exists($path)) {
                Storage::disk('unggahan')->delete($path);
            }
        }

        $id = $pindahan->id;
        $pindahan->delete();

        $this->audit->catat('pindahan.dihapus', MahasiswaPindahan::class, $id, $lama, null);
    }

    private function nomorSkOtomatis(int $tahun): string
    {
        $nomor = $this->penomoran->nomorBerikutnya('PINDAHAN', $tahun);
        $urut = (int) $nomor['nomor_urut'];
        $teks = (string) $nomor['nomor_surat'];

        while (MahasiswaPindahan::query()->where('nomor_sk', $teks)->exists()) {
            $urut++;
            $teks = sprintf('%03d/PINDAHAN/%d', $urut, $tahun);
        }

        return $teks;
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkas(MahasiswaPindahan $pindahan): array
    {
        return [
            'nama' => $pindahan->nama,
            'nik' => $pindahan->nik,
            'nisn' => $pindahan->nisn,
            'email' => $pindahan->email,
            'perguruan_tinggi_asal' => $pindahan->perguruan_tinggi_asal,
            'prodi_asal' => $pindahan->prodi_asal,
            'nim_asal' => $pindahan->nim_asal,
            'prodi_id' => $pindahan->prodi_id,
            'angkatan' => $pindahan->angkatan,
            'tahun_akademik_id' => $pindahan->tahun_akademik_id,
            'status' => $pindahan->status,
            'nomor_sk' => $pindahan->nomor_sk,
            'mahasiswa_id' => $pindahan->mahasiswa_id,
        ];
    }
}
