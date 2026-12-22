<?php

namespace App\Services;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\NotifikasiPerpustakaan;
use App\Models\PembayaranDendaPerpustakaan;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Models\ReservasiPerpustakaan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PerpustakaanService
{
    /**
     * Catat peminjaman baru. Mendukung scan/pilih eksemplar atau pilih buku yang tersedia.
     */
    public function pinjam(
        AnggotaPerpustakaan $anggota,
        Buku $buku,
        ?CarbonInterface $tanggalPinjam = null,
        ?User $petugas = null,
        ?EksemplarBuku $eksemplar = null,
        ?string $kodeInventaris = null,
        ?string $catatan = null,
    ): Peminjaman {
        $tanggalPinjam ??= now();
        $pengaturan = PengaturanPerpustakaan::aktif();

        if ($anggota->status_efektif === 'blokir') {
            $alasan = $anggota->alasan_blokir ? ' Alasan: '.$anggota->alasan_blokir : '';
            throw ValidationException::withMessages([
                'pinjam' => 'Anggota sedang diblokir dan tidak dapat meminjam buku.'.$alasan,
            ]);
        }

        if (! $anggota->aktif || $anggota->status_efektif !== 'aktif') {
            throw ValidationException::withMessages([
                'pinjam' => 'Anggota perpustakaan tidak aktif.',
            ]);
        }

        if ($anggota->isKadaluarsa()) {
            throw ValidationException::withMessages([
                'pinjam' => 'Masa berlaku keanggotaan sudah habis.',
            ]);
        }

        if ($this->evaluasiBlokirAnggota($anggota)) {
            $anggota->refresh();
            $alasan = $anggota->alasan_blokir ? ' '.$anggota->alasan_blokir : '';
            throw ValidationException::withMessages([
                'pinjam' => 'Anggota otomatis diblokir karena pelanggaran aturan sirkulasi.'.$alasan,
            ]);
        }

        return DB::transaction(function () use ($anggota, $buku, $tanggalPinjam, $petugas, $pengaturan, $eksemplar, $kodeInventaris, $catatan) {
            $kodeInventaris = $kodeInventaris !== null ? trim($kodeInventaris) : '';

            if ($kodeInventaris !== '') {
                $eksemplar = EksemplarBuku::query()
                    ->whereRaw('LOWER(kode_inventaris) = ?', [mb_strtolower($kodeInventaris)])
                    ->lockForUpdate()
                    ->first();

                if ($eksemplar === null) {
                    throw ValidationException::withMessages([
                        'kode_inventaris' => 'Kode inventaris "'.$kodeInventaris.'" tidak ditemukan.',
                    ]);
                }

                if ($eksemplar->status !== 'tersedia') {
                    throw ValidationException::withMessages([
                        'kode_inventaris' => 'Eksemplar '.$eksemplar->kode_inventaris.' berstatus '.$eksemplar->label_status.' dan tidak tersedia.',
                    ]);
                }

                $buku = Buku::query()->whereKey($eksemplar->buku_id)->lockForUpdate()->firstOrFail();
            } else {
                $buku = Buku::query()->whereKey($buku->id)->lockForUpdate()->firstOrFail();

                if ($eksemplar !== null) {
                    $eksemplar = EksemplarBuku::query()->whereKey($eksemplar->id)->lockForUpdate()->first();
                    if ($eksemplar === null || $eksemplar->buku_id !== $buku->id) {
                        throw ValidationException::withMessages([
                            'eksemplar_id' => 'Eksemplar tidak sesuai dengan buku yang dipilih.',
                        ]);
                    }
                    if ($eksemplar->status !== 'tersedia') {
                        throw ValidationException::withMessages([
                            'eksemplar_id' => 'Eksemplar '.$eksemplar->kode_inventaris.' tidak tersedia.',
                        ]);
                    }
                } else {
                    $eksemplar = EksemplarBuku::query()
                        ->where('buku_id', $buku->id)
                        ->where('status', 'tersedia')
                        ->orderBy('kode_inventaris')
                        ->lockForUpdate()
                        ->first();
                }
            }

            $sedangDipinjam = Peminjaman::query()
                ->where('anggota_id', $anggota->id)
                ->where('status', 'dipinjam')
                ->lockForUpdate()
                ->count();

            if ($sedangDipinjam >= $pengaturan->maks_pinjam) {
                throw ValidationException::withMessages([
                    'pinjam' => 'Anggota sudah meminjam '.$sedangDipinjam.' buku. Batas pinjam '
                        .$pengaturan->maks_pinjam.' buku.',
                ]);
            }

            if ($eksemplar === null) {
                $punyaEksemplar = EksemplarBuku::query()->where('buku_id', $buku->id)->exists();
                if ($punyaEksemplar || $buku->salinan_tersedia < 1) {
                    throw ValidationException::withMessages([
                        'pinjam' => 'Stok salinan buku habis atau tidak ada eksemplar yang tersedia.',
                    ]);
                }

                $buku->decrement('salinan_tersedia');
            } else {
                $eksemplar->update(['status' => 'dipinjam']);
                $buku->sinkronkanStokDariEksemplar();
            }

            $peminjaman = Peminjaman::create([
                'buku_id' => $buku->id,
                'eksemplar_id' => $eksemplar?->id,
                'anggota_id' => $anggota->id,
                'tanggal_pinjam' => $tanggalPinjam->toDateString(),
                'jatuh_tempo' => Carbon::parse($tanggalPinjam)->addDays($pengaturan->lama_pinjam_hari)->toDateString(),
                'jumlah_perpanjangan' => 0,
                'status' => 'dipinjam',
                'kondisi_kembali' => 'baik',
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'denda' => 0,
                'denda_dibayar' => 0,
                'denda_dibebaskan' => false,
                'diproses_oleh_id' => $petugas?->id,
            ]);

            $reservasiMilik = ReservasiPerpustakaan::query()
                ->where('buku_id', $buku->id)
                ->where('anggota_id', $anggota->id)
                ->where('status', 'tersedia')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($reservasiMilik !== null) {
                $reservasiMilik->update([
                    'status' => 'diambil',
                    'diambil_pada' => now(),
                    'peminjaman_id' => $peminjaman->id,
                    'eksemplar_id' => $eksemplar?->id ?? $reservasiMilik->eksemplar_id,
                    'diproses_oleh_id' => $petugas?->id,
                ]);
            }

            return $peminjaman;
        });
    }

    /**
     * Catat pengembalian. Eksemplar diperbarui sesuai kondisi, denda dihitung, dan antrean reservasi diproses.
     */
    public function kembalikan(
        Peminjaman $peminjaman,
        ?CarbonInterface $tanggalKembali = null,
        ?User $petugas = null,
        string $kondisiKembali = 'baik',
        ?string $catatan = null,
    ): Peminjaman {
        if ($peminjaman->status !== 'dipinjam') {
            throw ValidationException::withMessages([
                'pinjam' => 'Peminjaman ini sudah dikembalikan.',
            ]);
        }

        if (! array_key_exists($kondisiKembali, Peminjaman::KONDISI_KEMBALI)) {
            $kondisiKembali = 'baik';
        }

        $tanggalKembali ??= now();
        $pengaturan = PengaturanPerpustakaan::aktif();

        return DB::transaction(function () use ($peminjaman, $tanggalKembali, $petugas, $pengaturan, $kondisiKembali, $catatan) {
            $peminjaman = Peminjaman::query()->whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();
            $buku = Buku::query()->whereKey($peminjaman->buku_id)->lockForUpdate()->firstOrFail();
            $anggota = AnggotaPerpustakaan::query()->whereKey($peminjaman->anggota_id)->lockForUpdate()->firstOrFail();

            $denda = $this->hitungDenda(
                $peminjaman->jatuh_tempo,
                $tanggalKembali,
                $pengaturan->denda_per_hari,
                $pengaturan->denda_maksimal_efektif,
            );

            $catatanBaru = $catatan !== null && trim($catatan) !== '' ? trim($catatan) : $peminjaman->catatan;

            $peminjaman->update([
                'status' => 'dikembalikan',
                'kondisi_kembali' => $kondisiKembali,
                'catatan' => $catatanBaru,
                'tanggal_kembali' => $tanggalKembali->toDateString(),
                'denda' => $denda,
                'dikembalikan_oleh_id' => $petugas?->id,
                'diproses_oleh_id' => $peminjaman->diproses_oleh_id ?? $petugas?->id,
            ]);

            $eksemplar = null;
            if ($peminjaman->eksemplar_id !== null) {
                $eksemplar = EksemplarBuku::query()->whereKey($peminjaman->eksemplar_id)->lockForUpdate()->first();
            }

            if ($eksemplar !== null) {
                $statusBaru = match ($kondisiKembali) {
                    'rusak' => 'rusak',
                    'hilang' => 'hilang',
                    default => 'tersedia',
                };

                $dataEksemplar = ['status' => $statusBaru];
                if ($catatan !== null && trim($catatan) !== '') {
                    $dataEksemplar['catatan'] = trim($catatan);
                }

                $eksemplar->update($dataEksemplar);
                $buku->sinkronkanStokDariEksemplar();
            } elseif ($kondisiKembali === 'baik') {
                $buku->salinan_tersedia = min($buku->jumlah_salinan, $buku->salinan_tersedia + 1);
                $buku->save();
            }

            if ($denda > 0) {
                $this->kirimNotifikasi(
                    $anggota,
                    'denda',
                    'Denda Keterlambatan Tercatat',
                    'Pengembalian buku "'.$buku->judul.'" dikenakan denda sebesar Rp '.number_format($denda, 0, ',', '.').'.',
                    route('perpustakaan.pinjaman-saya.index'),
                    Peminjaman::class,
                    $peminjaman->id,
                );
            }

            if ($kondisiKembali === 'baik') {
                $this->prosesAntreanReservasi($buku, $eksemplar);
            }

            $this->evaluasiBlokirAnggota($anggota);

            return $peminjaman;
        });
    }

    /**
     * Perpanjang jatuh tempo peminjaman sesuai batas pengaturan dan selama tidak ada antrean reservasi.
     */
    public function perpanjang(
        Peminjaman $peminjaman,
        ?User $petugas = null,
        ?string $catatan = null,
    ): Peminjaman {
        if ($peminjaman->status !== 'dipinjam') {
            throw ValidationException::withMessages([
                'perpanjang' => 'Hanya peminjaman aktif yang dapat diperpanjang.',
            ]);
        }

        $pengaturan = PengaturanPerpustakaan::aktif();

        return DB::transaction(function () use ($peminjaman, $petugas, $catatan, $pengaturan) {
            $peminjaman = Peminjaman::query()->whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();
            $anggota = AnggotaPerpustakaan::query()->whereKey($peminjaman->anggota_id)->lockForUpdate()->firstOrFail();

            if ($anggota->status_efektif === 'blokir' || ! $anggota->aktif || $anggota->status_efektif !== 'aktif') {
                throw ValidationException::withMessages([
                    'perpanjang' => 'Perpanjangan ditolak karena anggota sedang diblokir atau tidak aktif.',
                ]);
            }

            if ($this->evaluasiBlokirAnggota($anggota)) {
                throw ValidationException::withMessages([
                    'perpanjang' => 'Perpanjangan ditolak karena anggota otomatis diblokir.',
                ]);
            }

            $maksPerpanjangan = $pengaturan->maks_perpanjangan_efektif;
            if ((int) $peminjaman->jumlah_perpanjangan >= $maksPerpanjangan) {
                throw ValidationException::withMessages([
                    'perpanjang' => 'Batas maksimal perpanjangan ('.$maksPerpanjangan.' kali) sudah tercapai.',
                ]);
            }

            $adaReservasi = ReservasiPerpustakaan::query()
                ->where('buku_id', $peminjaman->buku_id)
                ->aktif()
                ->exists();

            if ($adaReservasi) {
                throw ValidationException::withMessages([
                    'perpanjang' => 'Perpanjangan ditolak karena ada antrean reservasi untuk buku ini.',
                ]);
            }

            $basis = $peminjaman->jatuh_tempo && $peminjaman->jatuh_tempo->isFuture()
                ? $peminjaman->jatuh_tempo->copy()
                : today();

            $jatuhTempoBaru = $basis->addDays($pengaturan->lama_pinjam_hari);

            $dataUpdate = [
                'jatuh_tempo' => $jatuhTempoBaru->toDateString(),
                'jumlah_perpanjangan' => (int) $peminjaman->jumlah_perpanjangan + 1,
                'tanggal_perpanjangan_terakhir' => today()->toDateString(),
                'diperpanjang_oleh_id' => $petugas?->id,
            ];

            if ($catatan !== null && trim($catatan) !== '') {
                $dataUpdate['catatan'] = trim($catatan);
            }

            $peminjaman->update($dataUpdate);

            return $peminjaman;
        });
    }

    /**
     * Daftarkan anggota ke antrean reservasi FIFO saat stok buku habis.
     */
    public function buatReservasi(
        AnggotaPerpustakaan $anggota,
        Buku $buku,
        ?User $petugas = null,
        ?string $catatan = null,
    ): ReservasiPerpustakaan {
        if ($anggota->status_efektif === 'blokir' || ! $anggota->aktif || $anggota->status_efektif !== 'aktif') {
            throw ValidationException::withMessages([
                'reservasi' => 'Anggota tidak aktif atau sedang diblokir sehingga tidak dapat membuat reservasi.',
            ]);
        }

        $buku = Buku::query()->whereKey($buku->id)->firstOrFail();

        if ($buku->salinan_tersedia > 0) {
            throw ValidationException::withMessages([
                'reservasi' => 'Buku masih tersedia untuk dipinjam, tidak perlu reservasi.',
            ]);
        }

        $sedangMeminjam = Peminjaman::query()
            ->where('anggota_id', $anggota->id)
            ->where('buku_id', $buku->id)
            ->where('status', 'dipinjam')
            ->exists();

        if ($sedangMeminjam) {
            throw ValidationException::withMessages([
                'reservasi' => 'Anda sedang meminjam buku ini.',
            ]);
        }

        $sudahReservasi = ReservasiPerpustakaan::query()
            ->where('anggota_id', $anggota->id)
            ->where('buku_id', $buku->id)
            ->aktif()
            ->exists();

        if ($sudahReservasi) {
            throw ValidationException::withMessages([
                'reservasi' => 'Anda sudah berada dalam antrean reservasi buku ini.',
            ]);
        }

        return ReservasiPerpustakaan::create([
            'buku_id' => $buku->id,
            'anggota_id' => $anggota->id,
            'status' => 'menunggu',
            'tanggal_reservasi' => now(),
            'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            'diproses_oleh_id' => $petugas?->id,
        ]);
    }

    /**
     * Batalkan reservasi dan majukan antrean berikutnya bila sebelumnya berstatus tersedia.
     */
    public function batalkanReservasi(
        ReservasiPerpustakaan $reservasi,
        ?User $petugas = null,
        ?string $catatan = null,
    ): ReservasiPerpustakaan {
        if (! in_array($reservasi->status, ['menunggu', 'tersedia'], true)) {
            throw ValidationException::withMessages([
                'reservasi' => 'Reservasi ini sudah tidak aktif.',
            ]);
        }

        return DB::transaction(function () use ($reservasi, $petugas, $catatan) {
            $reservasi = ReservasiPerpustakaan::query()->whereKey($reservasi->id)->lockForUpdate()->firstOrFail();
            $sebelumnyaTersedia = $reservasi->status === 'tersedia';
            $buku = Buku::query()->whereKey($reservasi->buku_id)->first();
            $eksemplar = $reservasi->eksemplar_id ? EksemplarBuku::find($reservasi->eksemplar_id) : null;

            $reservasi->update([
                'status' => 'batal',
                'dibatalkan_pada' => now(),
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : $reservasi->catatan,
                'diproses_oleh_id' => $petugas?->id ?? $reservasi->diproses_oleh_id,
            ]);

            if ($sebelumnyaTersedia && $buku !== null && $buku->salinan_tersedia > 0) {
                $this->prosesAntreanReservasi($buku, $eksemplar);
            }

            return $reservasi;
        });
    }

    /**
     * Proses reservasi yang telah lewat batas waktu ambil menjadi kedaluwarsa dan majukan antrean.
     */
    public function kedaluwarsakanReservasi(?CarbonInterface $sekarang = null): int
    {
        $sekarang ??= now();
        $jumlah = 0;

        $daftar = ReservasiPerpustakaan::query()
            ->where('status', 'tersedia')
            ->whereNotNull('batas_ambil')
            ->where('batas_ambil', '<', $sekarang)
            ->orderBy('id')
            ->get();

        foreach ($daftar as $reservasi) {
            DB::transaction(function () use ($reservasi, &$jumlah) {
                $r = ReservasiPerpustakaan::query()->whereKey($reservasi->id)->lockForUpdate()->first();
                if ($r === null || $r->status !== 'tersedia') {
                    return;
                }

                $r->update(['status' => 'kedaluwarsa']);
                $jumlah++;

                $buku = Buku::find($r->buku_id);
                $eksemplar = $r->eksemplar_id ? EksemplarBuku::find($r->eksemplar_id) : null;
                if ($buku !== null && $buku->salinan_tersedia > 0) {
                    $this->prosesAntreanReservasi($buku, $eksemplar);
                }
            });
        }

        return $jumlah;
    }

    /**
     * Ubah reservasi yang sudah siap diambil menjadi peminjaman.
     */
    public function ambilReservasi(ReservasiPerpustakaan $reservasi, ?User $petugas = null): Peminjaman
    {
        if ($reservasi->status !== 'tersedia') {
            throw ValidationException::withMessages([
                'reservasi' => 'Hanya reservasi berstatus Siap Diambil yang dapat diproses menjadi peminjaman.',
            ]);
        }

        $anggota = AnggotaPerpustakaan::findOrFail($reservasi->anggota_id);
        $buku = Buku::findOrFail($reservasi->buku_id);
        $eksemplar = $reservasi->eksemplar_id ? EksemplarBuku::find($reservasi->eksemplar_id) : null;
        if ($eksemplar !== null && $eksemplar->status !== 'tersedia') {
            $eksemplar = null;
        }

        return $this->pinjam($anggota, $buku, now(), $petugas, $eksemplar, null, 'Pengambilan dari antrean reservasi #'.$reservasi->id);
    }

    /**
     * Majukan antrean reservasi FIFO paling depan untuk sebuah buku dan kirim notifikasi internal.
     */
    public function prosesAntreanReservasi(Buku $buku, ?EksemplarBuku $eksemplar = null): ?ReservasiPerpustakaan
    {
        $berikutnya = ReservasiPerpustakaan::query()
            ->where('buku_id', $buku->id)
            ->where('status', 'menunggu')
            ->orderBy('tanggal_reservasi')
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($berikutnya === null) {
            return null;
        }

        $batasHari = max(1, (int) config('perpustakaan.batas_ambil_reservasi_hari', 3));
        $batasAmbil = now()->addDays($batasHari);

        $berikutnya->update([
            'status' => 'tersedia',
            'tersedia_pada' => now(),
            'batas_ambil' => $batasAmbil,
            'eksemplar_id' => $eksemplar?->id,
        ]);

        $anggota = AnggotaPerpustakaan::find($berikutnya->anggota_id);
        if ($anggota !== null) {
            $this->kirimNotifikasi(
                $anggota,
                'reservasi_tersedia',
                'Buku Reservasi Siap Diambil',
                'Buku "'.$buku->judul.'" yang Anda reservasi sudah tersedia. Silakan ambil sebelum '.$batasAmbil->format('d/m/Y H:i').'.',
                route('perpustakaan.pinjaman-saya.index'),
                ReservasiPerpustakaan::class,
                $berikutnya->id,
            );
        }

        return $berikutnya;
    }

    /**
     * Catat pembayaran denda (boleh sebagian).
     */
    public function bayarDenda(
        Peminjaman $peminjaman,
        float|int|string $jumlah,
        string $metode = 'tunai',
        ?CarbonInterface $tanggalBayar = null,
        ?User $petugas = null,
        ?string $catatan = null,
    ): PembayaranDendaPerpustakaan {
        $jumlah = round((float) $jumlah, 2);
        $tanggalBayar ??= now();

        if (! array_key_exists($metode, PembayaranDendaPerpustakaan::METODE)) {
            $metode = 'tunai';
        }

        return DB::transaction(function () use ($peminjaman, $jumlah, $metode, $tanggalBayar, $petugas, $catatan) {
            $peminjaman = Peminjaman::query()->whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if ((float) $peminjaman->denda <= 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Peminjaman ini tidak memiliki denda.',
                ]);
            }

            if ($peminjaman->denda_dibebaskan) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Denda pada peminjaman ini sudah dibebaskan.',
                ]);
            }

            $sisa = $peminjaman->sisa_denda;
            if ($sisa <= 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Denda pada peminjaman ini sudah lunas.',
                ]);
            }

            if ($jumlah <= 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Nominal pembayaran harus lebih dari 0.',
                ]);
            }

            if ($jumlah > $sisa) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Nominal pembayaran melebihi sisa denda (Rp '.number_format($sisa, 0, ',', '.').').',
                ]);
            }

            $pembayaran = PembayaranDendaPerpustakaan::create([
                'peminjaman_id' => $peminjaman->id,
                'anggota_id' => $peminjaman->anggota_id,
                'jumlah' => $jumlah,
                'metode' => $metode,
                'tanggal_bayar' => $tanggalBayar->toDateString(),
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'diterima_oleh_id' => $petugas?->id,
            ]);

            $peminjaman->update([
                'denda_dibayar' => round((float) $peminjaman->denda_dibayar + $jumlah, 2),
            ]);

            return $pembayaran;
        });
    }

    /**
     * Bebaskan denda dengan alasan wajib (khusus pustakawan).
     */
    public function bebaskanDenda(Peminjaman $peminjaman, string $alasan, User $petugas): Peminjaman
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan pembebasan denda wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($peminjaman, $alasan, $petugas) {
            $peminjaman = Peminjaman::query()->whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if ((float) $peminjaman->denda <= 0) {
                throw ValidationException::withMessages([
                    'alasan' => 'Peminjaman ini tidak memiliki denda.',
                ]);
            }

            if ($peminjaman->denda_dibebaskan) {
                throw ValidationException::withMessages([
                    'alasan' => 'Denda ini sudah dibebaskan sebelumnya.',
                ]);
            }

            $peminjaman->update([
                'denda_dibebaskan' => true,
                'alasan_pembebasan_denda' => $alasan,
                'denda_dibebaskan_oleh_id' => $petugas->id,
                'denda_dibebaskan_pada' => now(),
            ]);

            $anggota = AnggotaPerpustakaan::find($peminjaman->anggota_id);
            $buku = Buku::find($peminjaman->buku_id);
            if ($anggota !== null) {
                $this->kirimNotifikasi(
                    $anggota,
                    'denda',
                    'Denda Dibebaskan',
                    'Denda buku "'.($buku?->judul ?? '-').'" sebesar Rp '.number_format((float) $peminjaman->denda, 0, ',', '.').' telah dibebaskan. Alasan: '.$alasan,
                    route('perpustakaan.pinjaman-saya.index'),
                    Peminjaman::class,
                    $peminjaman->id,
                );
            }

            return $peminjaman;
        });
    }

    /**
     * Evaluasi apakah anggota harus diblokir otomatis karena denda belum lunas atau keterlambatan.
     */
    public function evaluasiBlokirAnggota(AnggotaPerpustakaan $anggota): bool
    {
        if ($anggota->status_efektif === 'blokir') {
            return true;
        }

        $pengaturan = PengaturanPerpustakaan::aktif();
        $batasDenda = $pengaturan->blokir_denda_melebihi_efektif;
        $batasTerlambat = $pengaturan->blokir_terlambat_hari_efektif;

        $totalDenda = $anggota->totalDendaBelumLunas();
        $alasan = null;

        if ($batasDenda > 0 && $totalDenda > $batasDenda) {
            $alasan = 'Total denda belum lunas Rp '.number_format($totalDenda, 0, ',', '.')
                .' melebihi batas Rp '.number_format($batasDenda, 0, ',', '.').'.';
        }

        if ($alasan === null && $batasTerlambat > 0) {
            $pinjamanAktif = Peminjaman::query()
                ->where('anggota_id', $anggota->id)
                ->where('status', 'dipinjam')
                ->get();

            $maksTerlambat = $pinjamanAktif->max(fn (Peminjaman $p) => $p->hari_terlambat) ?? 0;

            if ($maksTerlambat > $batasTerlambat) {
                $alasan = 'Keterlambatan peminjaman mencapai '.$maksTerlambat
                    .' hari, melebihi batas '.$batasTerlambat.' hari.';
            }
        }

        if ($alasan === null) {
            return false;
        }

        $anggota->update([
            'status' => 'blokir',
            'aktif' => false,
            'diblokir_otomatis' => true,
            'alasan_blokir' => $alasan,
            'diblokir_pada' => now(),
        ]);

        $this->kirimNotifikasi(
            $anggota,
            'blokir',
            'Keanggotaan Diblokir Otomatis',
            'Status keanggotaan Anda diblokir otomatis. '.$alasan.' Hubungi pustakawan untuk penyelesaian.',
            route('perpustakaan.pinjaman-saya.index'),
            AnggotaPerpustakaan::class,
            $anggota->id,
        );

        return true;
    }

    /**
     * Buka blokir keanggotaan oleh pustakawan.
     */
    public function bukaBlokir(AnggotaPerpustakaan $anggota, User $petugas, ?string $catatan = null): AnggotaPerpustakaan
    {
        $data = [
            'status' => 'aktif',
            'aktif' => true,
            'diblokir_otomatis' => false,
            'alasan_blokir' => null,
            'diblokir_pada' => null,
        ];

        if ($catatan !== null && trim($catatan) !== '') {
            $data['catatan'] = trim($catatan);
        }

        $anggota->update($data);

        $this->kirimNotifikasi(
            $anggota,
            'blokir',
            'Blokir Keanggotaan Dibuka',
            'Status keanggotaan perpustakaan Anda telah diaktifkan kembali oleh '.$petugas->name.'.',
            route('perpustakaan.pinjaman-saya.index'),
            AnggotaPerpustakaan::class,
            $anggota->id,
        );

        return $anggota;
    }

    /**
     * Kirim notifikasi internal dalam aplikasi untuk anggota perpustakaan.
     */
    public function kirimNotifikasi(
        AnggotaPerpustakaan $anggota,
        string $jenis,
        string $judul,
        string $pesan,
        ?string $tautan = null,
        ?string $referensiTipe = null,
        ?int $referensiId = null,
    ): NotifikasiPerpustakaan {
        return NotifikasiPerpustakaan::create([
            'anggota_id' => $anggota->id,
            'jenis' => array_key_exists($jenis, NotifikasiPerpustakaan::JENIS) ? $jenis : 'info',
            'judul' => $judul,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'referensi_tipe' => $referensiTipe,
            'referensi_id' => $referensiId,
        ]);
    }

    /**
     * Buat pengingat jatuh tempo harian (tanpa duplikat per hari per peminjaman).
     */
    public function buatNotifikasiJatuhTempo(AnggotaPerpustakaan $anggota): int
    {
        $dibuat = 0;
        $aktif = Peminjaman::query()
            ->with('buku')
            ->where('anggota_id', $anggota->id)
            ->where('status', 'dipinjam')
            ->get();

        foreach ($aktif as $pinjam) {
            if ($pinjam->jatuh_tempo === null) {
                continue;
            }

            $hariSisa = (int) today()->diffInDays($pinjam->jatuh_tempo, false);
            if ($hariSisa > 1) {
                continue;
            }

            $sudahAda = NotifikasiPerpustakaan::query()
                ->where('anggota_id', $anggota->id)
                ->where('jenis', 'jatuh_tempo')
                ->where('referensi_tipe', Peminjaman::class)
                ->where('referensi_id', $pinjam->id)
                ->whereDate('created_at', today()->toDateString())
                ->exists();

            if ($sudahAda) {
                continue;
            }

            $judulBuku = $pinjam->buku?->judul ?? 'Buku';
            $pesan = $hariSisa < 0
                ? 'Peminjaman buku "'.$judulBuku.'" sudah terlambat '.abs($hariSisa).' hari (jatuh tempo '.$pinjam->jatuh_tempo->format('d/m/Y').').'
                : 'Peminjaman buku "'.$judulBuku.'" jatuh tempo pada '.$pinjam->jatuh_tempo->format('d/m/Y').'.';

            $this->kirimNotifikasi(
                $anggota,
                'jatuh_tempo',
                $hariSisa < 0 ? 'Peminjaman Terlambat' : 'Pengingat Jatuh Tempo',
                $pesan,
                route('perpustakaan.pinjaman-saya.index'),
                Peminjaman::class,
                $pinjam->id,
            );
            $dibuat++;
        }

        return $dibuat;
    }

    /**
     * Denda keterlambatan: jumlah hari lewat jatuh tempo dikali denda per hari, dibatasi denda maksimal bila > 0.
     */
    public function hitungDenda(
        CarbonInterface $jatuhTempo,
        CarbonInterface $tanggalKembali,
        float|int|string $dendaPerHari,
        float|int|string|null $dendaMaksimal = null,
    ): float {
        if ($tanggalKembali->lte($jatuhTempo)) {
            return 0.0;
        }

        $hari = (int) $jatuhTempo->diffInDays($tanggalKembali);
        $denda = round($hari * (float) $dendaPerHari, 2);

        if ($dendaMaksimal !== null && (float) $dendaMaksimal > 0) {
            $denda = min($denda, round((float) $dendaMaksimal, 2));
        }

        return $denda;
    }
}
