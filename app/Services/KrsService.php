<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KrsService
{
    public function __construct(
        private readonly PenilaianService $penilaian,
        private readonly KeuanganService $keuangan,
        private readonly KalenderProsesService $kalender,
        private readonly BlokAkademikService $blok,
    ) {}

    public function tahunAkademikAktif(): TahunAkademik
    {
        $tahunAkademik = TahunAkademik::aktif()->first();

        if (! $tahunAkademik) {
            throw ValidationException::withMessages([
                'krs' => 'Belum ada tahun akademik aktif. Hubungi admin akademik.',
            ]);
        }

        return $tahunAkademik;
    }

    public function krsAktif(Mahasiswa $mahasiswa): Krs
    {
        return Krs::firstOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'tahun_akademik_id' => $this->tahunAkademikAktif()->id,
            ],
            ['status' => 'draf'],
        );
    }

    public function batasSks(Mahasiswa $mahasiswa): int
    {
        $ipk = $this->penilaian->ipk($mahasiswa);
        $aturan = config('siakad.batas_sks');

        if ($ipk === null) {
            return $aturan[0]['sks'];
        }

        foreach ($aturan as $baris) {
            if ($ipk >= $baris['min_ipk']) {
                return $baris['sks'];
            }
        }

        return end($aturan)['sks'];
    }

    public function jumlahPendaftar(Kelas $kelas, ?int $kecualiKrsId = null): int
    {
        return $kelas->krsItem()
            ->whereHas('krs', function ($query) use ($kecualiKrsId) {
                $query->whereIn('status', ['diajukan', 'disetujui']);

                if ($kecualiKrsId !== null) {
                    $query->whereKeyNot($kecualiKrsId);
                }
            })
            ->count();
    }

    /**
     * Tambah kelas ke KRS. Baris kelas dikunci (lockForUpdate) di dalam transaksi
     * sebelum kapasitas dihitung, sehingga dua pengajuan bersamaan tidak bisa
     * sama-sama mendapat sisa kuota terakhir.
     */
    public function tambahKelas(Krs $krs, Kelas $kelas): KrsItem
    {
        return DB::transaction(function () use ($krs, $kelas) {
            $kelasTerkunci = Kelas::query()
                ->whereKey($kelas->id)
                ->lockForUpdate()
                ->firstOrFail();
            $kelasTerkunci->load('mataKuliah.prasyarat');

            $krsSegar = Krs::query()->with('mahasiswa')->findOrFail($krs->id);

            $this->validasiPemilihan($krsSegar, $kelasTerkunci);

            return $krsSegar->items()->create([
                'kelas_id' => $kelasTerkunci->id,
                'sks' => $kelasTerkunci->mataKuliah->sks,
            ]);
        });
    }

    public function hapusKelas(Krs $krs, KrsItem $item): void
    {
        if ($item->krs_id !== $krs->id) {
            throw ValidationException::withMessages(['krs' => 'Kelas bukan bagian dari KRS ini.']);
        }

        DB::transaction(function () use ($krs, $item) {
            Kelas::query()->whereKey($item->kelas_id)->lockForUpdate()->first();

            $krsSegar = Krs::query()->with('mahasiswa')->findOrFail($krs->id);

            if (! $krsSegar->bisaDiubah()) {
                throw ValidationException::withMessages(['krs' => 'KRS yang sudah diajukan tidak dapat diubah.']);
            }

            $this->pastikanStatusMahasiswa($krsSegar->mahasiswa);
            $this->pastikanMasaKrs($krsSegar);

            $item->delete();
        });
    }

    public function ajukan(Krs $krs): void
    {
        DB::transaction(function () use ($krs) {
            $krsSegar = Krs::query()->with('mahasiswa')->findOrFail($krs->id);

            if (! $krsSegar->bisaDiubah()) {
                throw ValidationException::withMessages(['krs' => 'KRS ini sudah diajukan sebelumnya.']);
            }

            $this->pastikanStatusMahasiswa($krsSegar->mahasiswa);
            $this->pastikanMasaKrs($krsSegar);

            $items = $krsSegar->items()->with(['kelas.mataKuliah', 'kelas.komponenNilai'])->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['krs' => 'Pilih minimal satu kelas sebelum mengajukan KRS.']);
            }

            if ($this->keuangan->blokirKrs($krsSegar->mahasiswa)) {
                $tunggakan = $this->keuangan->totalTunggakan($krsSegar->mahasiswa);

                throw ValidationException::withMessages([
                    'krs' => 'Pengajuan KRS diblokir karena tunggakan keuangan sebesar Rp '
                        .number_format($tunggakan, 0, ',', '.')
                        .'. Hubungi admin keuangan.',
                ]);
            }

            $kelasTerkunci = $this->kunciKelas($items->pluck('kelas_id')->all());

            foreach ($items as $item) {
                $kelas = $kelasTerkunci->get($item->kelas_id);

                if ($kelas === null) {
                    continue;
                }

                $kelas->setRelation('mataKuliah', $item->kelas->mataKuliah);
                $this->validasiKapasitas($kelas, $krsSegar->id);
            }

            $totalSks = (int) $items->sum('sks');
            $batas = $this->batasSks($krsSegar->mahasiswa);

            if ($totalSks > $batas) {
                throw ValidationException::withMessages([
                    'krs' => 'Total SKS melebihi batas '.$batas.' SKS.',
                ]);
            }

            $krsSegar->update([
                'status' => 'diajukan',
                'alasan_penolakan' => null,
                'diajukan_at' => now(),
                'disetujui_at' => null,
                'disetujui_oleh_id' => null,
            ]);
        });
    }

    /**
     * Setujui KRS. Kapasitas kelas dihitung ulang di dalam transaksi setelah
     * baris kelas dikunci, agar persetujuan tidak melampaui kuota.
     */
    public function setujui(Krs $krs, User $penyetuju): void
    {
        DB::transaction(function () use ($krs, $penyetuju) {
            $krsSegar = Krs::query()->findOrFail($krs->id);
            $this->pastikanStatusDiajukan($krsSegar);

            $items = $krsSegar->items()->with(['kelas.mataKuliah'])->get();
            $kelasTerkunci = $this->kunciKelas($items->pluck('kelas_id')->all());

            foreach ($items as $item) {
                $kelas = $kelasTerkunci->get($item->kelas_id);

                if ($kelas === null) {
                    continue;
                }

                $kelas->setRelation('mataKuliah', $item->kelas->mataKuliah);
                $this->validasiKapasitasDisetujui($kelas, $krsSegar->id);
            }

            $krsSegar->update([
                'status' => 'disetujui',
                'alasan_penolakan' => null,
                'disetujui_at' => now(),
                'disetujui_oleh_id' => $penyetuju->id,
            ]);
        });
    }

    public function tolak(Krs $krs, string $alasan): void
    {
        $this->pastikanStatusDiajukan($krs);

        $krs->update([
            'status' => 'ditolak',
            'alasan_penolakan' => $alasan,
            'disetujui_at' => null,
            'disetujui_oleh_id' => null,
        ]);
    }

    public function validasiPemilihan(Krs $krs, Kelas $kelas, ?int $abaikanItemId = null): void
    {
        if (! $krs->bisaDiubah()) {
            throw ValidationException::withMessages([
                'kelas' => 'KRS berstatus '.$krs->label_status.' tidak dapat diubah.',
            ]);
        }

        $mahasiswa = $krs->mahasiswa;

        $this->pastikanStatusMahasiswa($mahasiswa);
        $this->pastikanMasaKrs($krs);

        if ($kelas->tahun_akademik_id !== $krs->tahun_akademik_id) {
            throw ValidationException::withMessages(['kelas' => 'Kelas bukan bagian dari tahun akademik KRS ini.']);
        }

        if ($kelas->mataKuliah->prodi_id !== $mahasiswa->prodi_id) {
            throw ValidationException::withMessages(['kelas' => 'Mata kuliah ini bukan milik program studi Anda.']);
        }

        foreach ($kelas->mataKuliah->prasyarat as $prasyarat) {
            if (! $this->penilaian->sudahLulus($mahasiswa, $prasyarat->id)) {
                throw ValidationException::withMessages([
                    'kelas' => 'Prasyarat '.$prasyarat->kode.' '.$prasyarat->nama.' belum lulus.',
                ]);
            }
        }

        $itemLain = $krs->items()
            ->when($abaikanItemId !== null, fn ($query) => $query->whereKeyNot($abaikanItemId))
            ->with(['kelas.mataKuliah'])
            ->get();

        foreach ($itemLain as $item) {
            if ($item->kelas->mata_kuliah_id === $kelas->mata_kuliah_id) {
                throw ValidationException::withMessages([
                    'kelas' => 'Mata kuliah '.$kelas->mataKuliah->nama.' sudah ada di KRS Anda.',
                ]);
            }

            if ($this->jadwalBentrok($kelas, $item->kelas)) {
                throw ValidationException::withMessages([
                    'kelas' => 'Jadwal bentrok dengan '.$item->kelas->mataKuliah->nama
                        .' ('.$item->kelas->jadwal.').',
                ]);
            }
        }

        $this->validasiKapasitas($kelas, $krs->id);

        $totalSks = (int) $itemLain->sum('sks') + (int) $kelas->mataKuliah->sks;
        $batas = $this->batasSks($mahasiswa);

        if ($totalSks > $batas) {
            throw ValidationException::withMessages([
                'kelas' => 'Total SKS akan menjadi '.$totalSks.' SKS, melebihi batas '.$batas.' SKS.',
            ]);
        }
    }

    public function validasiKapasitas(Kelas $kelas, ?int $kecualiKrsId = null): void
    {
        $terpakai = $this->jumlahPendaftar($kelas, $kecualiKrsId);
        $kapasitas = (int) $kelas->kapasitas;

        if ($terpakai >= $kapasitas) {
            $nama = $kelas->mataKuliah?->nama ?? 'Mata kuliah';

            throw ValidationException::withMessages([
                'kelas' => 'Kelas '.$nama.' '.$kelas->kode_kelas.' sudah penuh.',
            ]);
        }
    }

    /**
     * Hitung kapasitas khusus persetujuan: hanya KRS berstatus disetujui yang
     * dihitung, sehingga KRS yang sedang diajukan tidak memblokir dirinya sendiri.
     */
    public function validasiKapasitasDisetujui(Kelas $kelas, ?int $kecualiKrsId = null): void
    {
        $terpakai = $kelas->krsItem()
            ->whereHas('krs', function ($query) use ($kecualiKrsId) {
                $query->where('status', 'disetujui');

                if ($kecualiKrsId !== null) {
                    $query->whereKeyNot($kecualiKrsId);
                }
            })
            ->count();

        if ($terpakai >= (int) $kelas->kapasitas) {
            $nama = $kelas->mataKuliah?->nama ?? 'Mata kuliah';

            throw ValidationException::withMessages([
                'kelas' => 'Kelas '.$nama.' '.$kelas->kode_kelas.' sudah penuh.',
            ]);
        }
    }

    /**
     * Kunci baris kelas yang terlibat, diurutkan berdasarkan ID agar urutan kunci
     * selalu sama dan tidak terjadi deadlock antar transaksi.
     *
     * @param  array<int, int|string>  $kelasIds
     * @return Collection<int, Kelas>
     */
    private function kunciKelas(array $kelasIds): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $kelasIds)));

        if ($ids === []) {
            return new Collection;
        }

        return Kelas::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    private function jadwalBentrok(Kelas $a, Kelas $b): bool
    {
        return $a->hari === $b->hari
            && $a->jam_mulai < $b->jam_selesai
            && $a->jam_selesai > $b->jam_mulai;
    }

    /**
     * Mahasiswa cuti, lulus, atau DO tidak boleh mengisi KRS.
     */
    public function pastikanStatusMahasiswa(Mahasiswa $mahasiswa): void
    {
        if ($mahasiswa->status === 'aktif') {
            return;
        }

        throw ValidationException::withMessages([
            'krs' => 'Mahasiswa berstatus '.$mahasiswa->label_status.' tidak dapat mengisi KRS. Hanya mahasiswa aktif yang dapat mengambil KRS.',
        ]);
    }

    /**
     * Tolak perubahan KRS di luar masa KRS kecuali ada override admin akademik.
     */
    public function pastikanMasaKrs(Krs $krs): void
    {
        $tahunAkademik = $krs->tahunAkademik;

        if ($tahunAkademik === null) {
            return;
        }

        if ($this->kalender->adaOverrideKrs($krs->mahasiswa, $tahunAkademik)) {
            return;
        }

        // Mode blok aktif: bila mahasiswa punya blok pada tahun akademik ini,
        // jadwal KRS mengikuti blok. Tanpa blok, tetap pakai kalender akademik.
        if ($this->blok->modeAktif()) {
            $blok = $this->blok->blokUntuk($krs->mahasiswa, $tahunAkademik);

            if ($blok !== null) {
                if ($this->blok->dalamMasaKrs($blok)) {
                    return;
                }

                throw ValidationException::withMessages([
                    'krs' => 'Di luar masa KRS blok. '.$this->blok->teksMasaKrs($blok).'. KRS tidak dapat diubah atau diajukan. Hubungi admin akademik untuk override.',
                ]);
            }
        }

        if ($this->kalender->dalamMasaKrs($tahunAkademik)) {
            return;
        }

        throw ValidationException::withMessages([
            'krs' => 'Di luar masa KRS ('.$this->kalender->teksMasaKrs($tahunAkademik).'). KRS tidak dapat diubah atau diajukan. Hubungi admin akademik untuk override.',
        ]);
    }

    private function pastikanStatusDiajukan(Krs $krs): void
    {
        if ($krs->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'krs' => 'Hanya KRS berstatus diajukan yang dapat diproses.',
            ]);
        }
    }
}
