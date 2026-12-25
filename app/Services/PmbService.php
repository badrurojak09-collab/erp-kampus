<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\GelombangPmb;
use App\Models\JenisTagihan;
use App\Models\KuotaPmbProdi;
use App\Models\Mahasiswa;
use App\Models\PendaftaranPmb;
use App\Models\PengaturanPmb;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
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

    public function modeStandar(): bool
    {
        return $this->pengaturan()->mode_kuota !== 'manual';
    }

    public function jumlahDosenAktif(Prodi $prodi): int
    {
        return Dosen::query()
            ->where('prodi_id', $prodi->id)
            ->aktif()
            ->count();
    }

    /**
     * Hitungan standar daya tampung dan kuota pendaftar satu prodi.
     * Daya tampung = jumlah dosen aktif x rasio dosen:mahasiswa.
     * Kuota pendaftar = daya tampung + cadangan (persen cadangan, minimal 1).
     *
     * @return array{daya_tampung:int, kuota:int, cadangan:int, dosen:int}
     */
    public function standarProdi(Prodi $prodi): array
    {
        $pengaturan = $this->pengaturan();
        $rasio = max(1, (int) ($pengaturan->rasio_dosen_mahasiswa ?: config('pmb.rasio_dosen_mahasiswa', 30)));
        $persen = max(0, (int) ($pengaturan->persen_cadangan ?? config('pmb.cadangan_persen', 20)));
        $dosen = $this->jumlahDosenAktif($prodi);
        $dayaTampung = $dosen * $rasio;
        $cadangan = $dayaTampung > 0 ? max(1, (int) ceil($dayaTampung * $persen / 100)) : 0;

        return [
            'daya_tampung' => $dayaTampung,
            'kuota' => $dayaTampung + $cadangan,
            'cadangan' => $cadangan,
            'dosen' => $dosen,
        ];
    }

    /**
     * Daya tampung dan kuota efektif satu prodi.
     * Urutan prioritas: override per prodi, standar (bila mode standar dan
     * gelombang memakai standar), lalu nilai manual gelombang.
     *
     * @return array{daya_tampung:int, kuota:int|null}
     */
    public function efektifProdi(Prodi $prodi, ?GelombangPmb $gelombang = null): array
    {
        $override = KuotaPmbProdi::where('prodi_id', $prodi->id)->first();
        $standar = $this->standarProdi($prodi);
        $pakaiStandar = $this->modeStandar()
            && ($gelombang?->pakai_standar ?? true)
            && $standar['daya_tampung'] > 0;

        $daya = $override?->daya_tampung;
        if ($daya === null) {
            $daya = $pakaiStandar
                ? $standar['daya_tampung']
                : ($gelombang?->daya_tampung ?? $standar['daya_tampung']);
        }

        $kuota = $override?->kuota;
        if ($kuota === null && $pakaiStandar) {
            $kuota = $standar['kuota'];
        }

        return [
            'daya_tampung' => max(1, (int) $daya),
            'kuota' => $kuota !== null ? max(1, (int) $kuota) : null,
        ];
    }

    /**
     * Kuota pendaftar efektif satu gelombang. Mode standar menjumlahkan kuota
     * efektif semua prodi; bila tidak tersedia, memakai kuota gelombang.
     */
    public function kuotaGelombangEfektif(GelombangPmb $gelombang): int
    {
        if ($this->modeStandar() && $gelombang->pakai_standar) {
            $total = 0;
            $ada = false;

            foreach (Prodi::query()->orderBy('id')->get() as $prodi) {
                $efektif = $this->efektifProdi($prodi, $gelombang);
                if ($efektif['kuota'] !== null) {
                    $total += $efektif['kuota'];
                    $ada = true;
                }
            }

            if ($ada) {
                return max(1, $total);
            }
        }

        return max(1, (int) $gelombang->kuota);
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

        if ($gelombang->pendaftaran()->count() >= $this->kuotaGelombangEfektif($gelombang)) {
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
                    $unggahan = app(UnggahanService::class);
                    if ($unggahan->gdriveAktif()) {
                        $hasil = $unggahan->simpan($berkas[$kolom], 'pmb/'.$gelombang->tahun, $gelombang->tahun);
                        $data[$kolom] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                        $data[$kolom.'_drive_id'] = $hasil['drive_id'];
                        $data[$kolom.'_penyimpanan'] = $hasil['driver'];
                    } else {
                        $data[$kolom] = $berkas[$kolom]->store('pmb/'.$gelombang->tahun, 'unggahan');
                        $data[$kolom.'_drive_id'] = null;
                        $data[$kolom.'_penyimpanan'] = 'lokal';
                    }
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
     * Daya tampung mengikuti override prodi / mode standar / nilai gelombang.
     */
    public function tetapkanStatus(GelombangPmb $gelombang): int
    {
        $persen = max(0, (int) ($this->pengaturan()->persen_cadangan ?? config('pmb.cadangan_persen', 20)));

        $daftar = PendaftaranPmb::where('gelombang_id', $gelombang->id)
            ->whereNotNull('peringkat')
            ->whereNotNull('skor_akhir')
            ->whereNotIn('status', ['gugur', 'daftar_ulang'])
            ->orderBy('prodi_pilihan_1_id')
            ->orderBy('peringkat')
            ->get();

        $jumlah = 0;

        DB::transaction(function () use ($daftar, $gelombang, $persen, &$jumlah) {
            $prodiLalu = null;
            $dayaTampung = 0;
            $cadangan = 0;

            foreach ($daftar as $pendaftaran) {
                if ($pendaftaran->prodi_pilihan_1_id !== $prodiLalu) {
                    $prodiLalu = $pendaftaran->prodi_pilihan_1_id;
                    $prodi = Prodi::find($prodiLalu);
                    $efektif = $prodi
                        ? $this->efektifProdi($prodi, $gelombang)
                        : ['daya_tampung' => (int) $gelombang->daya_tampung];
                    $dayaTampung = max(1, (int) $efektif['daya_tampung']);
                    $cadangan = $dayaTampung > 0
                        ? max(1, (int) ceil($dayaTampung * $persen / 100))
                        : 0;
                }

                $peringkat = (int) $pendaftaran->peringkat;

                if ($peringkat <= $dayaTampung) {
                    $status = 'lulus';
                } elseif ($peringkat <= $dayaTampung + $cadangan) {
                    $status = 'cadangan';
                } else {
                    $status = 'tidak_lulus';
                }

                $data = ['status' => $status];

                if ($status === 'lulus' && empty($pendaftaran->kode_daftar_ulang)) {
                    $data['kode_daftar_ulang'] = $this->buatKodeDaftarUlangUnik();
                }

                $pendaftaran->update($data);
                $jumlah++;
            }
        });

        return $jumlah;
    }

    /**
     * Kode unik daftar ulang untuk calon yang lulus seleksi.
     */
    public function buatKodeDaftarUlangUnik(): string
    {
        $alfabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $kode = 'DU-';
            for ($i = 0; $i < 8; $i++) {
                $kode .= $alfabet[random_int(0, strlen($alfabet) - 1)];
            }
        } while (PendaftaranPmb::where('kode_daftar_ulang', $kode)->exists());

        return $kode;
    }

    public function pastikanKodeDaftarUlang(PendaftaranPmb $pendaftaran): PendaftaranPmb
    {
        if (in_array($pendaftaran->status, ['lulus', 'daftar_ulang'], true) && empty($pendaftaran->kode_daftar_ulang)) {
            $pendaftaran->update(['kode_daftar_ulang' => $this->buatKodeDaftarUlangUnik()]);
        }

        return $pendaftaran->fresh();
    }

    /**
     * Konfirmasi daftar ulang oleh calon (tanpa login) tanpa kode.
     * Status tetap lulus sampai admin PMB memverifikasi.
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
     * Verifikasi daftar ulang otomatis memakai kode unik calon.
     */
    public function verifikasiDaftarUlangDenganKode(PendaftaranPmb $pendaftaran, string $kode): PendaftaranPmb
    {
        $kode = strtoupper(trim($kode));

        if ($kode === '' || empty($pendaftaran->kode_daftar_ulang)
            || ! hash_equals(strtoupper($pendaftaran->kode_daftar_ulang), $kode)) {
            throw ValidationException::withMessages([
                'kode_daftar_ulang' => 'Kode daftar ulang tidak valid.',
            ]);
        }

        return $this->daftarUlang($pendaftaran, null, $kode);
    }

    /**
     * Proses daftar ulang. Membuat akun mahasiswa, NIM otomatis, data mahasiswa,
     * serta tagihan dan pembayaran daftar ulang di modul keuangan.
     * Admin null berarti verifikasi otomatis lewat kode.
     */
    public function daftarUlang(PendaftaranPmb $pendaftaran, ?User $admin = null, ?string $kodeReferensi = null, bool $catatKeuangan = true, bool $buatAnggotaPerpustakaan = true): PendaftaranPmb
    {
        return DB::transaction(function () use ($pendaftaran, $admin, $kodeReferensi, $catatKeuangan, $buatAnggotaPerpustakaan) {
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

            if ($buatAnggotaPerpustakaan) {
                app(AnggotaPerpustakaanService::class)->pastikanUntukMahasiswa($mahasiswa);
            }

            if ($catatKeuangan) {
                $this->catatKeuanganDaftarUlang($mahasiswa, $pendaftaran, $pengaturan, $admin, $kodeReferensi);
            }

            $pendaftaran->update([
                'status' => 'daftar_ulang',
                'status_pembayaran' => 'lunas',
                'tanggal_daftar_ulang' => $pendaftaran->tanggal_daftar_ulang ?? today(),
                'biaya_daftar_ulang' => $pengaturan->biaya_daftar_ulang,
                'nim' => $nim,
                'mahasiswa_id' => $mahasiswa->id,
                'diverifikasi_oleh_id' => $admin?->id,
                'kode_daftar_ulang' => $pendaftaran->kode_daftar_ulang ?: $this->buatKodeDaftarUlangUnik(),
            ]);

            return $pendaftaran->fresh(['mahasiswa', 'gelombang', 'prodiPilihan1']);
        });
    }

    /**
     * Catat tagihan dan pembayaran daftar ulang di modul keuangan.
     */
    private function catatKeuanganDaftarUlang(
        Mahasiswa $mahasiswa,
        PendaftaranPmb $pendaftaran,
        PengaturanPmb $pengaturan,
        ?User $admin,
        ?string $kodeReferensi,
    ): void {
        $jenis = JenisTagihan::withTrashed()->where('kode', 'DAFTAR_ULANG')->first();

        if ($jenis === null) {
            $jenis = JenisTagihan::create([
                'kode' => 'DAFTAR_ULANG',
                'nama' => 'Biaya Daftar Ulang',
                'kategori' => 'lainnya',
                'denda_persen' => 0,
                'denda_nominal' => 0,
            ]);
        } elseif ($jenis->trashed()) {
            $jenis->restore();
        }

        $tahun = TahunAkademik::aktif()->first()
            ?? TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->first();

        if ($tahun === null) {
            $angkatan = (int) $pendaftaran->gelombang->tahun;
            $tahun = TahunAkademik::create([
                'tahun' => $angkatan.'/'.($angkatan + 1),
                'semester' => 'ganjil',
                'is_aktif' => true,
            ]);
        }

        $nominal = round((float) $pengaturan->biaya_daftar_ulang, 2);
        $nomor = app(KeuanganService::class)->nomorTagihan($mahasiswa, $tahun, $jenis);

        $tagihan = Tagihan::create([
            'nomor' => $nomor,
            'mahasiswa_id' => $mahasiswa->id,
            'jenis_tagihan_id' => $jenis->id,
            'tahun_akademik_id' => $tahun->id,
            'nominal' => $nominal,
            'potongan' => 0,
            'jatuh_tempo' => today()->toDateString(),
            'status' => 'lunas',
            'keterangan' => 'Daftar ulang PMB '.$pendaftaran->nomor_pendaftaran,
        ]);

        if ($nominal <= 0) {
            return;
        }

        $pembayaran = $tagihan->pembayaran()->create([
            'nomor_referensi' => $kodeReferensi ?: 'DAFTAR-ULANG-'.$pendaftaran->nomor_pendaftaran,
            'metode' => 'tunai',
            'tanggal_bayar' => today()->toDateString(),
            'nominal' => $nominal,
            'status' => 'terverifikasi',
            'catatan' => $admin
                ? 'Pembayaran daftar ulang diverifikasi admin PMB.'
                : 'Pembayaran daftar ulang diverifikasi otomatis dengan kode.',
            'diverifikasi_oleh_id' => $admin?->id,
            'diverifikasi_at' => now(),
        ]);

        app(PembayaranService::class)->buatKuitansi($pembayaran);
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
