<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Tagihan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QrisService
{
    public function pengaturan(): array
    {
        return PengaturanSistem::aktif()->qrisConfig();
    }

    public function aktif(): bool
    {
        $qris = $this->pengaturan();

        return $qris['aktif'] && $qris['gambar'] !== null && $qris['gambar'] !== '';
    }

    /**
     * Mulai pembayaran QRIS dengan nominal unik 3 digit.
     */
    public function mulai(Tagihan $tagihan, Mahasiswa $mahasiswa): Pembayaran
    {
        if (! $this->aktif()) {
            throw ValidationException::withMessages(['qris' => 'Pembayaran QRIS sedang tidak aktif.']);
        }

        $sisa = round($tagihan->sisa(), 2);

        if ($sisa <= 0) {
            throw ValidationException::withMessages(['qris' => 'Tagihan ini sudah lunas.']);
        }

        return DB::transaction(function () use ($tagihan, $sisa) {
            $lama = Pembayaran::query()
                ->where('tagihan_id', $tagihan->id)
                ->where('metode', 'qris')
                ->where('status', 'menunggu')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();

            foreach ($lama as $item) {
                if (! $item->qrisKedaluwarsa()) {
                    return $item;
                }

                $item->update([
                    'status' => 'ditolak',
                    'catatan' => 'Kedaluwarsa: batas waktu pembayaran QRIS terlewati.',
                    'diverifikasi_at' => now(),
                ]);
            }

            $kodeUnik = $this->kodeUnikBaru();
            $nominal = round($sisa + $kodeUnik, 2);
            $batasJam = max(1, (int) config('dokumen.qris_batas_default', 24));
            $batasJam = (int) ($this->pengaturan()['batas_jam'] ?? $batasJam);

            return $tagihan->pembayaran()->create([
                'nomor_referensi' => 'QRIS-'.$tagihan->id.'-'.$kodeUnik,
                'nomor_qris' => 'QRIS'.now()->format('ymd').str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                'metode' => 'qris',
                'tanggal_bayar' => now()->toDateString(),
                'nominal' => $nominal,
                'kode_unik' => $kodeUnik,
                'status' => 'menunggu',
                'qris_expired_at' => now()->addHours($batasJam),
                'catatan' => 'Menunggu pembayaran QRIS dan unggah bukti.',
            ]);
        });
    }

    public function unggahBukti(Pembayaran $pembayaran, UploadedFile $berkas): Pembayaran
    {
        if (! $pembayaran->isQris()) {
            throw ValidationException::withMessages(['bukti' => 'Pembayaran ini bukan pembayaran QRIS.']);
        }

        if ($pembayaran->status !== 'menunggu') {
            throw ValidationException::withMessages(['bukti' => 'Pembayaran ini sudah diproses.']);
        }

        if ($pembayaran->qrisKedaluwarsa()) {
            throw ValidationException::withMessages(['bukti' => 'Waktu pembayaran QRIS sudah habis. Silakan mulai ulang.']);
        }

        if ($pembayaran->bukti_bayar) {
            Storage::disk('unggahan')->delete($pembayaran->bukti_bayar);
        }

        $hasil = app(UnggahanService::class)->simpan($berkas, 'qris/bukti', now()->year);

        $pembayaran->update([
            'bukti_bayar' => $hasil['driver'] === 'lokal' ? $hasil['path'] : null,
            'bukti_bayar_drive_id' => $hasil['drive_id'],
            'bukti_bayar_penyimpanan' => $hasil['driver'],
            'catatan' => 'Bukti pembayaran diunggah dan menunggu verifikasi admin keuangan.',
        ]);

        if (! empty($hasil['peringatan'])) {
            $pembayaran->update(['catatan' => $pembayaran->catatan.' (Peringatan: '.$hasil['peringatan'].')']);
        }

        return $pembayaran->fresh();
    }

    /**
     * Simpan pengaturan QRIS dan tangani unggah/hapus gambar.
     *
     * @param  array<string, mixed>  $data
     */
    public function simpanPengaturan(
        PengaturanSistem $pengaturan,
        array $data,
        ?UploadedFile $gambar = null,
        bool $hapusGambar = false,
    ): PengaturanSistem {
        if ($hapusGambar && $pengaturan->qris_gambar) {
            Storage::disk('unggahan')->delete($pengaturan->qris_gambar);
            $data['qris_gambar'] = null;
        }

        if ($gambar !== null) {
            if ($pengaturan->qris_gambar) {
                Storage::disk('unggahan')->delete($pengaturan->qris_gambar);
            }
            $data['qris_gambar'] = $gambar->store('qris', 'unggahan');
        }

        $pengaturan->update($data);

        return $pengaturan->fresh();
    }

    private function kodeUnikBaru(): int
    {
        for ($coba = 0; $coba < 50; $coba++) {
            $kode = random_int(100, 999);
            $dipakai = Pembayaran::query()
                ->where('metode', 'qris')
                ->where('status', 'menunggu')
                ->where('kode_unik', $kode)
                ->exists();

            if (! $dipakai) {
                return $kode;
            }
        }

        return random_int(100, 999);
    }
}
