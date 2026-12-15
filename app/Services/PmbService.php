<?php

namespace App\Services;

use App\Models\GelombangPmb;
use App\Models\Mahasiswa;
use App\Models\PendaftaranPmb;
use App\Models\PengaturanPmb;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class PmbService
{
    public function pengaturan(): PengaturanPmb
    {
        return PengaturanPmb::aktif();
    }

    /**
     * Alasan gelombang tidak bisa menerima pendaftaran, atau null bila boleh.
     */
    public function cekGelombang(GelombangPmb $gelombang, ?Carbon $tanggal = null): ?string
    {
        if (! $gelombang->is_aktif) {
            return 'Gelombang pendaftaran tidak aktif.';
        }

        $tanggal = ($tanggal ?? today())->copy()->startOfDay();

        if ($tanggal->lt($gelombang->tanggal_buka)) {
            return 'Pendaftaran gelombang ini belum dibuka.';
        }

        if ($tanggal->gt($gelombang->tanggal_tutup)) {
            return 'Gelombang pendaftaran sudah ditutup.';
        }

        if ($gelombang->pendaftaran()->count() >= $gelombang->kuota) {
            return 'Kuota gelombang pendaftaran sudah penuh.';
        }

        return null;
    }

    /**
     * @return array{nomor_urut: int, nomor_pendaftaran: string}
     */
    public function nomorBerikutnya(GelombangPmb $gelombang): array
    {
        $urut = (int) PendaftaranPmb::where('gelombang_id', $gelombang->id)->max('nomor_urut') + 1;
        $digit = (int) config('pmb.digit_urut_nomor', 4);

        $nomor = str_replace(
            ['{tahun}', '{gelombang}', '{urut}'],
            [
                (string) $gelombang->tahun,
                str_pad((string) $gelombang->id, 2, '0', STR_PAD_LEFT),
                str_pad((string) $urut, $digit, '0', STR_PAD_LEFT),
            ],
            (string) config('pmb.format_nomor', 'PMB-{tahun}-{gelombang}-{urut}'),
        );

        return ['nomor_urut' => $urut, 'nomor_pendaftaran' => $nomor];
    }

    /**
     * Simpan pendaftaran baru. Menolak bila gelombang tutup, belum buka, atau kuota penuh.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $berkas
     */
    public function daftar(array $data, array $berkas = []): PendaftaranPmb
    {
        $tanggalAcuan = isset($data['tanggal_acuan']) ? Carbon::parse($data['tanggal_acuan']) : null;
        unset($data['tanggal_acuan']);

        return DB::transaction(function () use ($data, $berkas, $tanggalAcuan) {
            /** @var GelombangPmb $gelombang */
            $gelombang = GelombangPmb::query()->lockForUpdate()->findOrFail($data['gelombang_id']);

            if ($alasan = $this->cekGelombang($gelombang, $tanggalAcuan)) {
                throw ValidationException::withMessages(['pendaftaran' => $alasan]);
            }

            $nomor = $this->nomorBerikutnya($gelombang);

            foreach (['berkas_ijazah', 'berkas_rapor', 'berkas_foto'] as $kolom) {
                if (isset($berkas[$kolom]) && $berkas[$kolom] instanceof UploadedFile) {
                    $data[$kolom] = $berkas[$kolom]->store('pmb/'.$gelombang->tahun, 'unggahan');
                }
            }

            return PendaftaranPmb::create(array_merge($data, [
                'nomor_urut' => $nomor['nomor_urut'],
                'nomor_pendaftaran' => $nomor['nomor_pendaftaran'],
                'status' => 'baru',
                'status_pembayaran' => 'belum',
            ]));
        });
    }

    public function verifikasi(PendaftaranPmb $pendaftaran): PendaftaranPmb
    {
        if ($pendaftaran->status !== 'baru') {
            throw ValidationException::withMessages([
                'status' => 'Hanya pendaftar berstatus baru yang bisa diverifikasi.',
            ]);
        }

        $pendaftaran->update(['status' => 'terverifikasi']);

        return $pendaftaran->fresh();
    }

    public function hitungSkor(?float $skorRapor, ?float $skorTes): ?float
    {
        if ($skorRapor === null || $skorTes === null) {
            return null;
        }

        $pengaturan = $this->pengaturan();

        return round(
            $skorRapor * (float) $pengaturan->bobot_rapor / 100
            + $skorTes * (float) $pengaturan->bobot_tes / 100,
            2,
        );
    }

    public function simpanSkor(PendaftaranPmb $pendaftaran, ?float $skorRapor, ?float $skorTes): PendaftaranPmb
    {
        if (! in_array($pendaftaran->status, ['baru', 'terverifikasi'], true)) {
            throw ValidationException::withMessages([
                'skor' => 'Skor hanya bisa diisi untuk pendaftar berstatus baru atau terverifikasi.',
            ]);
        }

        $pendaftaran->update([
            'skor_rapor' => $skorRapor,
            'skor_tes' => $skorTes,
            'skor_akhir' => $this->hitungSkor($skorRapor, $skorTes),
            'peringkat' => null,
        ]);

        return $pendaftaran->fresh();
    }

    /**
     * Buat peringkat per prodi pilihan pertama berdasarkan skor akhir.
     */
    public function hitungPeringkat(GelombangPmb $gelombang): int
    {
        $daftar = PendaftaranPmb::where('gelombang_id', $gelombang->id)
            ->whereNotNull('skor_akhir')
            ->whereNotIn('status', ['gugur', 'daftar_ulang'])
            ->orderBy('prodi_pilihan_1_id')
            ->orderByDesc('skor_akhir')
            ->orderBy('id')
            ->get();

        $jumlah = 0;
        $prodiLalu = null;
        $nomor = 0;

        DB::transaction(function () use ($daftar, &$jumlah, &$prodiLalu, &$nomor) {
            foreach ($daftar as $pendaftaran) {
                if ($pendaftaran->prodi_pilihan_1_id !== $prodiLalu) {
                    $prodiLalu = $pendaftaran->prodi_pilihan_1_id;
                    $nomor = 0;
                }

                $nomor++;
                $pendaftaran->update(['peringkat' => $nomor]);
                $jumlah++;
            }
        });

        return $jumlah;
    }

    /**
     * Tetapkan lulus, cadangan, atau tidak lulus berdasarkan peringkat per prodi.
     */
    public function tetapkanStatus(GelombangPmb $gelombang): int
    {
        $kuota = (int) $gelombang->daya_tampung;
        $cadangan = $kuota > 0
            ? max(1, (int) ceil($kuota * (float) config('pmb.cadangan_persen', 20) / 100))
            : 0;

        $daftar = PendaftaranPmb::where('gelombang_id', $gelombang->id)
            ->whereNotNull('peringkat')
            ->whereNotNull('skor_akhir')
            ->whereNotIn('status', ['gugur', 'daftar_ulang'])
            ->orderBy('prodi_pilihan_1_id')
            ->orderBy('peringkat')
            ->get();

        $jumlah = 0;

        DB::transaction(function () use ($daftar, $kuota, $cadangan, &$jumlah) {
            foreach ($daftar as $pendaftaran) {
                $peringkat = (int) $pendaftaran->peringkat;

                if ($peringkat <= $kuota) {
                    $status = 'lulus';
                } elseif ($peringkat <= $kuota + $cadangan) {
                    $status = 'cadangan';
                } else {
                    $status = 'tidak_lulus';
                }

                $pendaftaran->update(['status' => $status]);
                $jumlah++;
            }
        });

        return $jumlah;
    }

    /**
     * Konfirmasi daftar ulang oleh calon (tanpa login).
     */
    public function konfirmasiDaftarUlang(PendaftaranPmb $pendaftaran): PendaftaranPmb
    {
        if ($pendaftaran->status !== 'lulus') {
            throw ValidationException::withMessages([
                'daftar_ulang' => 'Hanya calon berstatus lulus yang bisa melakukan daftar ulang.',
            ]);
        }

        if (! $this->pengaturan()->dalamPeriodeDaftarUlang()) {
            throw ValidationException::withMessages([
                'daftar_ulang' => 'Daftar ulang sedang tidak dibuka atau sudah melewati batas tanggal.',
            ]);
        }

        if ($pendaftaran->tanggal_daftar_ulang === null) {
            $pendaftaran->update(['tanggal_daftar_ulang' => today()]);
        }

        return $pendaftaran->fresh();
    }

    /**
     * Verifikasi pembayaran daftar ulang oleh admin PMB. Membuat akun mahasiswa,
     * NIM otomatis, dan data mahasiswa.
     */
    public function daftarUlang(PendaftaranPmb $pendaftaran, User $admin): PendaftaranPmb
    {
        return DB::transaction(function () use ($pendaftaran, $admin) {
            /** @var PendaftaranPmb $pendaftaran */
            $pendaftaran = PendaftaranPmb::query()->lockForUpdate()->findOrFail($pendaftaran->id);

            if ($pendaftaran->status === 'daftar_ulang' || $pendaftaran->mahasiswa_id) {
                throw ValidationException::withMessages([
                    'daftar_ulang' => 'Pendaftar sudah melakukan daftar ulang.',
                ]);
            }

            if ($pendaftaran->status !== 'lulus') {
                throw ValidationException::withMessages([
                    'daftar_ulang' => 'Hanya calon berstatus lulus yang bisa melakukan daftar ulang.',
                ]);
            }

            $pengaturan = $this->pengaturan();

            if (! $pengaturan->dalamPeriodeDaftarUlang()) {
                throw ValidationException::withMessages([
                    'daftar_ulang' => 'Daftar ulang di luar periode yang ditentukan.',
                ]);
            }

            $email = strtolower(trim($pendaftaran->email));
            $user = User::where('email', $email)->first();

            if ($user && $user->mahasiswa()->exists()) {
                throw ValidationException::withMessages([
                    'daftar_ulang' => 'Email sudah dipakai akun mahasiswa lain.',
                ]);
            }

            if (! $user) {
                $user = User::create([
                    'name' => $pendaftaran->nama,
                    'email' => $email,
                    'password' => $pendaftaran->tanggal_lahir->format('dmY'),
                ]);
            }

            Role::findOrCreate('mahasiswa', 'web');
            $user->assignRole('mahasiswa');

            $prodi = Prodi::findOrFail($pendaftaran->prodi_pilihan_1_id);
            $angkatan = (int) $pendaftaran->gelombang->tahun;
            $nim = $this->nimBerikutnya($prodi, $angkatan);

            $mahasiswa = Mahasiswa::create([
                'nim' => $nim,
                'nama' => $pendaftaran->nama,
                'prodi_id' => $prodi->id,
                'angkatan' => $angkatan,
                'tanggal_masuk' => today()->toDateString(),
                'jenis_kelamin' => $pendaftaran->jenis_kelamin,
                'tanggal_lahir' => $pendaftaran->tanggal_lahir->toDateString(),
                'no_hp' => $pendaftaran->telepon,
                'email' => $email,
                'status' => 'aktif',
                'user_id' => $user->id,
            ]);

            $pendaftaran->update([
                'status' => 'daftar_ulang',
                'status_pembayaran' => 'lunas',
                'tanggal_daftar_ulang' => $pendaftaran->tanggal_daftar_ulang ?? today(),
                'biaya_daftar_ulang' => $pengaturan->biaya_daftar_ulang,
                'nim' => $nim,
                'mahasiswa_id' => $mahasiswa->id,
                'diverifikasi_oleh_id' => $admin->id,
            ]);

            return $pendaftaran->fresh(['mahasiswa', 'gelombang', 'prodiPilihan1']);
        });
    }

    public function nimBerikutnya(Prodi $prodi, int $angkatan): string
    {
        $format = PengaturanSistem::aktif()->format_nim ?: (string) config('pmb.format_nim', '{tahun}{kode_prodi}{urut}');
        $digit = (int) config('pmb.digit_urut_nim', 3);

        $jumlah = Mahasiswa::withTrashed()
            ->where('prodi_id', $prodi->id)
            ->where('angkatan', $angkatan)
            ->count();

        $urut = $jumlah + 1;

        do {
            $nim = str_replace(
                ['{tahun}', '{kode_prodi}', '{urut}'],
                [
                    (string) $angkatan,
                    $prodi->kode_prodi,
                    str_pad((string) $urut, $digit, '0', STR_PAD_LEFT),
                ],
                $format,
            );
            $urut++;
        } while (Mahasiswa::withTrashed()->where('nim', $nim)->exists());

        return $nim;
    }

    /**
     * Tandai gugur calon lulus yang tidak konfirmasi daftar ulang sampai batas tanggal.
     */
    public function tandaiGugurOtomatis(?Carbon $tanggal = null): int
    {
        $pengaturan = $this->pengaturan();

        if (! $pengaturan->daftar_ulang_selesai) {
            return 0;
        }

        $hariIni = ($tanggal ?? today())->copy()->startOfDay();

        if ($hariIni->lte($pengaturan->daftar_ulang_selesai)) {
            return 0;
        }

        return PendaftaranPmb::where('status', 'lulus')
            ->whereNull('tanggal_daftar_ulang')
            ->update(['status' => 'gugur']);
    }
}
