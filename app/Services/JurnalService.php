<?php

namespace App\Services;

use App\Models\AkunKeuangan;
use App\Models\Jurnal;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class JurnalService
{
    public function pastikanAkunDasar(): void
    {
        foreach (AkunKeuangan::DASAR as $akun) {
            AkunKeuangan::firstOrCreate(['kode' => $akun['kode']], [
                'nama' => $akun['nama'],
                'tipe' => $akun['tipe'],
                'is_aktif' => true,
            ]);
        }
    }

    /**
     * Tentukan akun kredit pendapatan/piutang sesuai jenis tagihan.
     */
    public function akunKredit(Tagihan $tagihan): AkunKeuangan
    {
        $this->pastikanAkunDasar();

        $jenis = $tagihan->jenisTagihan;
        $teks = strtolower(($jenis?->kode ?? '').' '.($jenis?->nama ?? ''));
        $kategori = $jenis?->kategori;

        $kode = match (true) {
            $kategori === 'spp', str_contains($teks, 'spp'), str_contains($teks, 'ukt') => '4101',
            $kategori === 'uang_gedung', str_contains($teks, 'daftar'), str_contains($teks, 'gedung') => '4102',
            $kategori === 'lainnya', $kategori === 'denda' => '4103',
            default => '1201',
        };

        return AkunKeuangan::where('kode', $kode)->firstOrFail();
    }

    public function catatPembayaran(Pembayaran $pembayaran, ?User $pengguna = null): ?Jurnal
    {
        if ($pembayaran->status !== 'terverifikasi') {
            return null;
        }

        $this->pastikanAkunDasar();

        $ada = Jurnal::query()
            ->where('referensi_type', Pembayaran::class)
            ->where('referensi_id', $pembayaran->id)
            ->where('sumber', '!=', 'pembalikan')
            ->first();

        if ($ada !== null) {
            return $ada;
        }

        $pembayaran->loadMissing(['tagihan.jenisTagihan', 'tagihan.mahasiswa']);

        return DB::transaction(function () use ($pembayaran, $pengguna) {
            $nominal = round((float) $pembayaran->nominal, 2);
            $kodeUnik = (int) ($pembayaran->kode_unik ?? 0);
            $nilaiTagihan = max(0, round($nominal - $kodeUnik, 2));

            $kas = AkunKeuangan::where('kode', '1101')->firstOrFail();
            $kreditUtama = $this->akunKredit($pembayaran->tagihan);
            $pendapatanLain = AkunKeuangan::where('kode', '4103')->firstOrFail();

            $tagihan = $pembayaran->tagihan;
            $keterangan = 'Pembayaran '.$tagihan?->jenisTagihan?->nama.' '.$pembayaran->nomor_referensi;

            $jurnal = $this->buatJurnal([
                'tanggal' => $pembayaran->tanggal_bayar ?? now()->toDateString(),
                'keterangan' => $keterangan,
                'sumber' => $pembayaran->isQris() ? 'pembayaran_qris' : 'pembayaran',
                'referensi_type' => Pembayaran::class,
                'referensi_id' => $pembayaran->id,
                'created_by' => $pengguna?->id,
            ]);

            $jurnal->detail()->create([
                'akun_id' => $kas->id,
                'debit' => $nominal,
                'kredit' => 0,
                'keterangan' => 'Kas masuk '.$pembayaran->nomor_referensi,
            ]);

            if ($nilaiTagihan > 0) {
                $jurnal->detail()->create([
                    'akun_id' => $kreditUtama->id,
                    'debit' => 0,
                    'kredit' => $nilaiTagihan,
                    'keterangan' => $tagihan?->jenisTagihan?->nama ?? 'Pendapatan',
                ]);
            }

            if ($kodeUnik > 0) {
                $jurnal->detail()->create([
                    'akun_id' => $pendapatanLain->id,
                    'debit' => 0,
                    'kredit' => (float) $kodeUnik,
                    'keterangan' => 'Selisih kode unik QRIS',
                ]);
            }

            return $jurnal->load('detail.akun');
        });
    }

    /**
     * Balik jurnal milik pembayaran yang sudah dibuat. Riwayat tidak dihapus.
     */
    public function balikPembayaran(Pembayaran $pembayaran, ?User $pengguna = null, string $alasan = 'Pembatalan pembayaran'): ?Jurnal
    {
        $asli = Jurnal::query()
            ->with('detail')
            ->where('referensi_type', Pembayaran::class)
            ->where('referensi_id', $pembayaran->id)
            ->where('sumber', '!=', 'pembalikan')
            ->first();

        if ($asli === null) {
            return null;
        }

        $sudah = Jurnal::query()->where('dibalik_dari_id', $asli->id)->exists();

        if ($sudah) {
            return null;
        }

        return DB::transaction(function () use ($asli, $pembayaran, $pengguna, $alasan) {
            $jurnal = $this->buatJurnal([
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Pembalikan: '.$alasan.' ('.$asli->nomor.')',
                'sumber' => 'pembalikan',
                'referensi_type' => Pembayaran::class,
                'referensi_id' => $pembayaran->id,
                'dibalik_dari_id' => $asli->id,
                'created_by' => $pengguna?->id,
            ]);

            foreach ($asli->detail as $baris) {
                $jurnal->detail()->create([
                    'akun_id' => $baris->akun_id,
                    'debit' => $baris->kredit,
                    'kredit' => $baris->debit,
                    'keterangan' => 'Pembalikan '.($baris->keterangan ?? ''),
                ]);
            }

            return $jurnal->load('detail.akun');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buatJurnal(array $data): Jurnal
    {
        $tanggal = Carbon::parse($data['tanggal']);
        $prefix = 'JRN/'.$tanggal->format('Y/m').'/';
        $urutTerakhir = Jurnal::query()
            ->where('nomor', 'like', $prefix.'%')
            ->lockForUpdate()
            ->count();

        $nomor = $prefix.str_pad((string) ($urutTerakhir + 1), 4, '0', STR_PAD_LEFT);
        $data['nomor'] = $nomor;
        $data['tanggal'] = $tanggal->toDateString();

        return Jurnal::create($data);
    }

    /**
     * Neraca saldo per tanggal.
     *
     * @return array{baris: array<int, array<string, mixed>>, total_debit: float, total_kredit: float, tanggal: string}
     */
    public function neracaSaldo(string $tanggal): array
    {
        $waktu = Carbon::parse($tanggal)->toDateString();

        $akun = AkunKeuangan::query()->orderBy('kode')->get();
        $mutasi = DB::table('jurnal_detail')
            ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.jurnal_id')
            ->whereDate('jurnal.tanggal', '<=', $waktu)
            ->groupBy('jurnal_detail.akun_id')
            ->selectRaw('jurnal_detail.akun_id, SUM(jurnal_detail.debit) as total_debit, SUM(jurnal_detail.kredit) as total_kredit')
            ->get()
            ->keyBy('akun_id');

        $baris = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach ($akun as $item) {
            $data = $mutasi[$item->id] ?? null;
            $debit = (float) ($data->total_debit ?? 0);
            $kredit = (float) ($data->total_kredit ?? 0);
            $selisih = round($debit - $kredit, 2);

            $baris[] = [
                'akun' => $item,
                'debit' => $debit,
                'kredit' => $kredit,
                'saldo_debit' => $selisih > 0 ? $selisih : 0.0,
                'saldo_kredit' => $selisih < 0 ? abs($selisih) : 0.0,
            ];

            $totalDebit += max(0, $selisih);
            $totalKredit += max(0, -$selisih);
        }

        return [
            'tanggal' => $waktu,
            'baris' => $baris,
            'total_debit' => round($totalDebit, 2),
            'total_kredit' => round($totalKredit, 2),
        ];
    }

    /**
     * Rekap penerimaan per jenis tagihan per bulan.
     *
     * @return array{dari: string, sampai: string, bulan: array<int, string>, jenis: array<int, string>, matriks: array<string, array<string, float>>, total_bulan: array<string, float>, total_jenis: array<string, float>, total: float}
     */
    public function rekapPenerimaan(string $dari, string $sampai): array
    {
        $awal = Carbon::parse($dari)->startOfDay();
        $akhir = Carbon::parse($sampai)->endOfDay();

        $pembayaran = Pembayaran::query()
            ->where('status', 'terverifikasi')
            ->whereDate('tanggal_bayar', '>=', $awal->toDateString())
            ->whereDate('tanggal_bayar', '<=', $akhir->toDateString())
            ->with(['tagihan.jenisTagihan'])
            ->orderBy('tanggal_bayar')
            ->get();

        $bulan = [];
        $kursor = $awal->copy()->startOfMonth();
        while ($kursor->lte($akhir)) {
            $bulan[] = $kursor->format('Y-m');
            $kursor->addMonth();
        }

        $jenis = [];
        $matriks = [];
        $totalBulan = [];
        $totalJenis = [];

        foreach ($bulan as $b) {
            $totalBulan[$b] = 0.0;
        }

        foreach ($pembayaran as $item) {
            $namaJenis = $item->tagihan?->jenisTagihan?->nama ?? 'Tanpa Jenis';
            $kunciBulan = ($item->tanggal_bayar ?? $item->created_at)->format('Y-m');
            $jenis[$namaJenis] = true;
            $matriks[$namaJenis][$kunciBulan] = ($matriks[$namaJenis][$kunciBulan] ?? 0) + (float) $item->nominal;
            $totalBulan[$kunciBulan] = ($totalBulan[$kunciBulan] ?? 0) + (float) $item->nominal;
            $totalJenis[$namaJenis] = ($totalJenis[$namaJenis] ?? 0) + (float) $item->nominal;
        }

        $daftarJenis = array_keys($jenis);
        sort($daftarJenis);

        return [
            'dari' => $awal->toDateString(),
            'sampai' => $akhir->toDateString(),
            'bulan' => $bulan,
            'jenis' => $daftarJenis,
            'matriks' => $matriks,
            'total_bulan' => $totalBulan,
            'total_jenis' => $totalJenis,
            'total' => (float) $pembayaran->sum('nominal'),
        ];
    }
}
