<?php

namespace App\Services;

use App\Models\Beasiswa;
use App\Models\BlokirKrsOverride;
use App\Models\JenisTagihan;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Models\TarifTagihan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KeuanganService
{
    /**
     * Tarif yang berlaku untuk seorang mahasiswa.
     * Urutan prioritas: tarif khusus mahasiswa, lalu prodi + angkatan,
     * lalu prodi, lalu angkatan, lalu tarif umum.
     */
    public function nominalUntuk(Mahasiswa $mahasiswa, JenisTagihan $jenis): float
    {
        $tarif = TarifTagihan::query()
            ->where('jenis_tagihan_id', $jenis->id)
            ->where(function ($query) use ($mahasiswa) {
                $query->whereNull('mahasiswa_id')->orWhere('mahasiswa_id', $mahasiswa->id);
            })
            ->where(function ($query) use ($mahasiswa) {
                $query->whereNull('prodi_id')->orWhere('prodi_id', $mahasiswa->prodi_id);
            })
            ->where(function ($query) use ($mahasiswa) {
                $query->whereNull('angkatan')->orWhere('angkatan', $mahasiswa->angkatan);
            })
            ->orderByRaw('mahasiswa_id IS NULL')
            ->orderByRaw('prodi_id IS NULL')
            ->orderByRaw('angkatan IS NULL')
            ->orderByDesc('id')
            ->first();

        return $tarif ? (float) $tarif->nominal : 0.0;
    }

    /**
     * Hitung ulang nominal satu tagihan yang masih 0, memakai tarif terbaru.
     * Tidak menimpa tagihan dengan nominal > 0 atau yang sudah punya pembayaran.
     * Mengembalikan true jika nominal berubah.
     */
    public function hitungUlangNominal(Tagihan $tagihan): bool
    {
        if ((float) $tagihan->nominal > 0) {
            return false;
        }

        if ($tagihan->pembayaran()->exists()) {
            return false;
        }

        if ($tagihan->trashed()) {
            return false;
        }

        $mahasiswa = $tagihan->mahasiswa;
        $jenis = $tagihan->jenisTagihan;
        if ($mahasiswa === null || $jenis === null) {
            return false;
        }

        $nominalBaru = $this->nominalUntuk($mahasiswa, $jenis);
        if ($nominalBaru <= 0) {
            return false;
        }

        $tagihan->update(['nominal' => $nominalBaru]);

        return true;
    }

    /**
     * Hitung ulang nominal banyak tagihan yang masih 0 dalam suatu cakupan.
     *
     * @return array{diperbarui:int, tetap_nol:int, dilewati:int, updated:int, still_zero:int, skipped:int}
     */
    public function hitungUlangTagihanNol(
        ?TahunAkademik $tahunAkademik = null,
        ?JenisTagihan $jenis = null,
        ?int $prodiId = null,
        ?int $angkatan = null,
    ): array {
        $diperbarui = 0;
        $tetapNol = 0;
        $dilewati = 0;

        $query = Tagihan::query()
            ->with(['mahasiswa', 'jenisTagihan'])
            ->where('nominal', 0)
            ->whereNull('deleted_at');

        if ($tahunAkademik !== null) {
            $query->where('tahun_akademik_id', $tahunAkademik->id);
        }
        if ($jenis !== null) {
            $query->where('jenis_tagihan_id', $jenis->id);
        }
        if ($prodiId !== null) {
            $query->whereHas('mahasiswa', fn ($q) => $q->where('prodi_id', $prodiId));
        }
        if ($angkatan !== null) {
            $query->whereHas('mahasiswa', fn ($q) => $q->where('angkatan', $angkatan));
        }

        foreach ($query->get() as $tagihan) {
            if ($tagihan->pembayaran()->exists()) {
                $dilewati++;

                continue;
            }

            if ($this->hitungUlangNominal($tagihan)) {
                $diperbarui++;
            } else {
                $tetapNol++;
            }
        }

        return [
            'diperbarui' => $diperbarui,
            'tetap_nol' => $tetapNol,
            'dilewati' => $dilewati,
            'updated' => $diperbarui,
            'still_zero' => $tetapNol,
            'skipped' => $dilewati,
        ];
    }

    // Alias untuk kompatibilitas penamaan.
    public function recalculateNominal(Tagihan $tagihan): bool
    {
        return $this->hitungUlangNominal($tagihan);
    }

    public function perbaruiNominalNol(Tagihan $tagihan): bool
    {
        return $this->hitungUlangNominal($tagihan);
    }

    public function recalcNominal(Tagihan $tagihan): bool
    {
        return $this->hitungUlangNominal($tagihan);
    }

    public function hitungUlangNominalTagihan(Tagihan $tagihan): bool
    {
        return $this->hitungUlangNominal($tagihan);
    }

    public function recalculateZeroTagihan(
        ?TahunAkademik $tahunAkademik = null,
        ?JenisTagihan $jenis = null,
        ?int $prodiId = null,
        ?int $angkatan = null,
    ): array {
        return $this->hitungUlangTagihanNol($tahunAkademik, $jenis, $prodiId, $angkatan);
    }

    public function perbaruiTagihanNol(
        ?TahunAkademik $tahunAkademik = null,
        ?JenisTagihan $jenis = null,
        ?int $prodiId = null,
        ?int $angkatan = null,
    ): array {
        return $this->hitungUlangTagihanNol($tahunAkademik, $jenis, $prodiId, $angkatan);
    }

    public function recalcZeroTagihan(
        ?TahunAkademik $tahunAkademik = null,
        ?JenisTagihan $jenis = null,
        ?int $prodiId = null,
        ?int $angkatan = null,
    ): array {
        return $this->hitungUlangTagihanNol($tahunAkademik, $jenis, $prodiId, $angkatan);
    }

    public function beasiswaAktif(Mahasiswa $mahasiswa, TahunAkademik $tahunAkademik): ?Beasiswa
    {
        return Beasiswa::query()
            ->where('tahun_akademik_id', $tahunAkademik->id)
            ->where('is_aktif', true)
            ->whereHas('mahasiswa', fn ($query) => $query->whereKey($mahasiswa->id))
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Buat tagihan massal untuk satu jenis tagihan pada satu tahun akademik.
     * Memakai chunk dan satu transaksi database; tagihan yang sudah ada dilewati.
     *
     * @return array{dibuat:int, dilewati:int}
     */
    public function generateTagihan(
        TahunAkademik $tahunAkademik,
        JenisTagihan $jenis,
        ?int $prodiId,
        ?int $angkatan,
        CarbonInterface $jatuhTempo,
        ?string $keterangan = null,
    ): array {
        $dibuat = 0;
        $dilewati = 0;

        DB::transaction(function () use ($tahunAkademik, $jenis, $prodiId, $angkatan, $jatuhTempo, $keterangan, &$dibuat, &$dilewati) {
            $sudahAda = Tagihan::withTrashed()
                ->where('tahun_akademik_id', $tahunAkademik->id)
                ->where('jenis_tagihan_id', $jenis->id)
                ->pluck('mahasiswa_id')
                ->flip();

            Mahasiswa::query()
                ->aktif()
                ->when($prodiId !== null, fn ($query) => $query->where('prodi_id', $prodiId))
                ->when($angkatan !== null, fn ($query) => $query->where('angkatan', $angkatan))
                ->with('prodi')
                ->orderBy('id')
                ->chunkById(200, function (Collection $siswa) use ($tahunAkademik, $jenis, $jatuhTempo, $keterangan, $sudahAda, &$dibuat, &$dilewati) {
                    $baris = [];
                    $waktu = now();

                    foreach ($siswa as $mahasiswa) {
                        if ($sudahAda->has($mahasiswa->id)) {
                            $dilewati++;

                            continue;
                        }

                        $nominal = $this->nominalUntuk($mahasiswa, $jenis);
                        $beasiswa = $this->beasiswaAktif($mahasiswa, $tahunAkademik);
                        $potongan = $beasiswa ? $beasiswa->hitungPotongan($nominal) : 0.0;

                        $baris[] = [
                            'nomor' => $this->nomorTagihan($mahasiswa, $tahunAkademik, $jenis),
                            'mahasiswa_id' => $mahasiswa->id,
                            'jenis_tagihan_id' => $jenis->id,
                            'tahun_akademik_id' => $tahunAkademik->id,
                            'beasiswa_id' => $beasiswa?->id,
                            'nominal' => $nominal,
                            'potongan' => $potongan,
                            'jatuh_tempo' => $jatuhTempo->toDateString(),
                            'status' => 'belum_bayar',
                            'keterangan' => $keterangan,
                            'created_at' => $waktu,
                            'updated_at' => $waktu,
                        ];

                        $sudahAda->put($mahasiswa->id, true);
                        $dibuat++;
                    }

                    if ($baris !== []) {
                        Tagihan::insert($baris);
                    }
                });
        });

        return ['dibuat' => $dibuat, 'dilewati' => $dilewati];
    }

    public function nomorTagihan(Mahasiswa $mahasiswa, TahunAkademik $tahunAkademik, JenisTagihan $jenis): string
    {
        return sprintf(
            'INV/%s-%s/%s/%s',
            $tahunAkademik->tahun,
            strtoupper($tahunAkademik->semester),
            strtoupper($jenis->kode),
            $mahasiswa->nim,
        );
    }

    public function totalTunggakan(Mahasiswa $mahasiswa): float
    {
        $tagihan = Tagihan::query()
            ->belumLunas()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->with(['pembayaran', 'jenisTagihan'])
            ->get();

        return round((float) $tagihan->sum(fn (Tagihan $item) => $item->sisa()), 2);
    }

    public function punyaTunggakan(Mahasiswa $mahasiswa): bool
    {
        return $this->totalTunggakan($mahasiswa) > 0;
    }

    public function blokirKrs(Mahasiswa $mahasiswa): bool
    {
        if (! config('keuangan.blokir_krs')) {
            return false;
        }

        if (! $this->punyaTunggakan($mahasiswa)) {
            return false;
        }

        return ! $this->adaOverride($mahasiswa);
    }

    public function adaOverride(Mahasiswa $mahasiswa): bool
    {
        return BlokirKrsOverride::where('mahasiswa_id', $mahasiswa->id)->exists();
    }

    public function overrideBlokir(Mahasiswa $mahasiswa, User $oleh, string $alasan): BlokirKrsOverride
    {
        return BlokirKrsOverride::updateOrCreate(
            ['mahasiswa_id' => $mahasiswa->id],
            ['alasan' => $alasan, 'oleh_id' => $oleh->id],
        );
    }

    public function batalkanOverride(Mahasiswa $mahasiswa): void
    {
        BlokirKrsOverride::where('mahasiswa_id', $mahasiswa->id)->delete();
    }

    /**
     * Ringkasan laporan keuangan untuk periode dan filter yang dipilih.
     *
     * @param  array{dari?:string|null, sampai?:string|null, prodi_id?:int|null, jenis_tagihan_id?:int|null}  $filter
     * @return array<string, mixed>
     */
    public function laporan(array $filter): array
    {
        $dari = filled($filter['dari'] ?? null)
            ? Carbon::parse($filter['dari'])->startOfDay()
            : now()->startOfYear();
        $sampai = filled($filter['sampai'] ?? null)
            ? Carbon::parse($filter['sampai'])->endOfDay()
            : now()->endOfDay();

        $prodiId = $filter['prodi_id'] ?? null;
        $jenisId = $filter['jenis_tagihan_id'] ?? null;

        $pembayaran = Pembayaran::query()
            ->where('status', 'terverifikasi')
            ->whereDate('tanggal_bayar', '>=', $dari->toDateString())
            ->whereDate('tanggal_bayar', '<=', $sampai->toDateString())
            ->when($prodiId !== null, fn ($query) => $query->whereHas(
                'tagihan.mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $prodiId),
            ))
            ->when($jenisId !== null, fn ($query) => $query->whereHas(
                'tagihan',
                fn ($sub) => $sub->where('jenis_tagihan_id', $jenisId),
            ))
            ->with(['tagihan.mahasiswa.prodi', 'tagihan.jenisTagihan', 'kuitansi'])
            ->orderBy('tanggal_bayar')
            ->get();

        $penerimaanBulanan = $pembayaran
            ->groupBy(fn (Pembayaran $item) => $item->tanggal_bayar->format('Y-m'))
            ->map(fn (Collection $items, string $bulan) => [
                'bulan' => $bulan,
                'total' => (float) $items->sum('nominal'),
            ])
            ->sortKeys()
            ->values();

        $perProdi = $pembayaran
            ->groupBy(fn (Pembayaran $item) => $item->tagihan?->mahasiswa?->prodi?->nama ?? 'Tanpa Prodi')
            ->map(fn (Collection $items, string $nama) => [
                'nama' => $nama,
                'total' => (float) $items->sum('nominal'),
            ])
            ->sortByDesc('total')
            ->values();

        $perJenis = $pembayaran
            ->groupBy(fn (Pembayaran $item) => $item->tagihan?->jenisTagihan?->nama ?? 'Tanpa Jenis')
            ->map(fn (Collection $items, string $nama) => [
                'nama' => $nama,
                'total' => (float) $items->sum('nominal'),
            ])
            ->sortByDesc('total')
            ->values();

        $tunggakan = Tagihan::query()
            ->belumLunas()
            ->when($prodiId !== null, fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $prodiId),
            ))
            ->when($jenisId !== null, fn ($query) => $query->where('jenis_tagihan_id', $jenisId))
            ->with(['pembayaran', 'jenisTagihan', 'mahasiswa.prodi'])
            ->orderBy('jatuh_tempo')
            ->get();

        $jatuhTempo = $tunggakan
            ->filter(fn (Tagihan $item) => $item->jatuh_tempo !== null && $item->jatuh_tempo->lt(today()))
            ->values();

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'pembayaran' => $pembayaran,
            'penerimaan_bulanan' => $penerimaanBulanan,
            'per_prodi' => $perProdi,
            'per_jenis' => $perJenis,
            'total_penerimaan' => (float) $pembayaran->sum('nominal'),
            'tunggakan' => $tunggakan,
            'total_tunggakan' => (float) $tunggakan->sum(fn (Tagihan $item) => $item->sisa()),
            'jatuh_tempo' => $jatuhTempo,
        ];
    }
}
