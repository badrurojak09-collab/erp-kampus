<?php

namespace App\Services\Feeder;

use App\Models\Dosen;
use App\Models\FeederSinkronLog;
use App\Models\Kelas;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MbkmKonversi;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\RplMataKuliah;
use App\Models\TahunAkademik;
use App\Services\PenilaianService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;
use Throwable;

class FeederSyncService
{
    /**
     * @var array<int, string>
     */
    public const MODUL = [
        'prodi',
        'mahasiswa',
        'dosen',
        'mata_kuliah',
        'kelas',
        'krs',
        'nilai',
        'lulusan',
    ];

    /**
     * @var array<int, string>
     */
    public const JENIS_MAPPING = [
        'prodi',
        'mahasiswa',
        'dosen',
        'mata_kuliah',
        'tahun_akademik',
        'kelas',
    ];

    public function __construct(
        private FeederClientInterface $client,
        private PenilaianService $penilaian,
    ) {}

    /**
     * @return array{url:string, kode_pt:string, username:string, password:string}|null
     */
    public function konfigurasi(): ?array
    {
        $pengaturan = PengaturanSistem::aktif();

        if (! $pengaturan->feeder_aktif
            || trim((string) $pengaturan->feeder_url) === ''
            || trim((string) $pengaturan->feeder_username) === ''
            || trim((string) $pengaturan->feeder_password) === '') {
            return null;
        }

        return [
            'url' => trim((string) $pengaturan->feeder_url),
            'kode_pt' => trim((string) $pengaturan->feeder_kode_pt),
            'username' => trim((string) $pengaturan->feeder_username),
            'password' => (string) $pengaturan->feeder_password,
        ];
    }

    public function alasanBelumSiap(): ?string
    {
        $pengaturan = PengaturanSistem::aktif();

        if (! $pengaturan->feeder_aktif) {
            return 'Integrasi PDDIKTI Feeder belum diaktifkan di Pengaturan Sistem.';
        }

        if (trim((string) $pengaturan->feeder_url) === ''
            || trim((string) $pengaturan->feeder_username) === ''
            || trim((string) $pengaturan->feeder_password) === '') {
            return 'Kredensial PDDIKTI Feeder belum lengkap di Pengaturan Sistem.';
        }

        return null;
    }

    /**
     * @return array{ok:bool, pesan:string}
     */
    public function tesKoneksi(): array
    {
        $alasan = $this->alasanBelumSiap();

        if ($alasan !== null) {
            return ['ok' => false, 'pesan' => $alasan];
        }

        return $this->client->tesKoneksi($this->konfigurasi());
    }

    /**
     * Kirim data per modul. Setiap modul dibatasi config('feeder.chunk') item.
     *
     * @param  array<int, string>  $modul
     * @param  array<string, int>  $kursor
     * @return array{
     *     modul: array<string, array{sukses:int, gagal:int, diproses:int, ada_lagi:bool, kursor:?int, log_id:?int}>,
     *     lanjut: array{modul:array<int,string>, kursor:array<string,int>}|null,
     *     total_sukses:int, total_gagal:int, pesan:string
     * }
     */
    public function sinkron(array $modul, array $kursor = []): array
    {
        $kredensial = $this->konfigurasi();

        if ($kredensial === null) {
            throw new RuntimeException((string) $this->alasanBelumSiap());
        }

        $hasil = [];
        $lanjutModul = [];
        $lanjutKursor = [];
        $totalSukses = 0;
        $totalGagal = 0;

        foreach (array_values(array_unique($modul)) as $namaModul) {
            if (! in_array($namaModul, self::MODUL, true)) {
                continue;
            }

            $mulaiDari = max(0, (int) ($kursor[$namaModul] ?? 0));
            $hasilModul = $this->sinkronModul($namaModul, $kredensial, $mulaiDari);
            $hasil[$namaModul] = $hasilModul;

            $totalSukses += $hasilModul['sukses'];
            $totalGagal += $hasilModul['gagal'];

            if ($hasilModul['ada_lagi'] && $hasilModul['kursor'] !== null) {
                $lanjutModul[] = $namaModul;
                $lanjutKursor[$namaModul] = $hasilModul['kursor'];
            }
        }

        if ($hasil === []) {
            $pesan = 'Pilih minimal satu modul untuk disinkronkan.';
        } elseif ($totalSukses === 0 && $totalGagal === 0) {
            $pesan = 'Sinkron selesai. Tidak ada data yang perlu dikirim.';
        } else {
            $pesan = 'Sinkron selesai: '.$totalSukses.' berhasil, '.$totalGagal.' gagal.';
        }

        if ($lanjutModul !== []) {
            $pesan .= ' Masih ada data tersisa. Klik "Lanjutkan Sinkron" untuk mengirim sisanya.';
        }

        return [
            'modul' => $hasil,
            'lanjut' => $lanjutModul !== [] ? ['modul' => $lanjutModul, 'kursor' => $lanjutKursor] : null,
            'total_sukses' => $totalSukses,
            'total_gagal' => $totalGagal,
            'pesan' => $pesan,
        ];
    }

    /**
     * @param  array{url:string, kode_pt:string, username:string, password:string}  $kredensial
     * @return array{sukses:int, gagal:int, diproses:int, ada_lagi:bool, kursor:?int, log_id:?int}
     */
    public function sinkronModul(string $modul, array $kredensial, int $mulaiDari = 0): array
    {
        $mulai = now();
        $chunk = max(1, (int) config('feeder.chunk', 25));

        if ($mulaiDari === 0) {
            $this->petakanOtomatis($modul, $kredensial);
        }

        $items = $this->queryModul($modul)
            ->where('id', '>', $mulaiDari)
            ->orderBy('id')
            ->limit($chunk + 1)
            ->get();

        $adaLagi = $items->count() > $chunk;
        $items = $items->take($chunk)->values();

        if ($items->isEmpty()) {
            return [
                'sukses' => 0,
                'gagal' => 0,
                'diproses' => 0,
                'ada_lagi' => false,
                'kursor' => null,
                'log_id' => null,
            ];
        }

        $sukses = 0;
        $gagal = 0;
        $daftarError = [];

        foreach ($items as $item) {
            try {
                $hasil = $this->kirimItem($modul, $item, $kredensial);

                if ($hasil['ok']) {
                    $sukses++;
                } else {
                    $gagal++;
                    $daftarError[] = [
                        'data' => $this->labelItem($modul, $item),
                        'pesan' => (string) $hasil['error'],
                    ];
                }
            } catch (Throwable $e) {
                $gagal++;
                $daftarError[] = [
                    'data' => $this->labelItem($modul, $item),
                    'pesan' => $e->getMessage(),
                ];
            }
        }

        $label = (string) config('feeder.modul.'.$modul.'.label', $modul);
        $ringkasan = $label.': '.$sukses.' berhasil, '.$gagal.' gagal dari '.$items->count().' data.';

        $log = FeederSinkronLog::create([
            'user_id' => auth()->id(),
            'modul' => $modul,
            'mulai_at' => $mulai,
            'selesai_at' => now(),
            'jumlah_sukses' => $sukses,
            'jumlah_gagal' => $gagal,
            'ringkasan' => $ringkasan,
            'daftar_error' => $daftarError === [] ? null : array_slice($daftarError, 0, 100),
        ]);

        return [
            'sukses' => $sukses,
            'gagal' => $gagal,
            'diproses' => $items->count(),
            'ada_lagi' => $adaLagi,
            'kursor' => $adaLagi ? (int) $items->last()->id : null,
            'log_id' => $log->id,
        ];
    }

    /**
     * @param  array{url:string, kode_pt:string, username:string, password:string}  $kredensial
     * @return array{ok:bool, error:?string}
     */
    private function kirimItem(string $modul, Model $item, array $kredensial): array
    {
        $payload = $this->payloadItem($modul, $item);
        $metode = (array) config('feeder.metode.'.$modul, []);
        $punyaId = trim((string) ($item->feeder_id ?? '')) !== '';
        $fungsi = (string) ($punyaId ? ($metode['update'] ?? '') : ($metode['insert'] ?? ''));

        if ($fungsi === '') {
            return ['ok' => false, 'error' => 'Nama method Feeder untuk modul '.$modul.' belum diatur di config/feeder.php.'];
        }

        $hasil = $this->client->panggil($fungsi, $payload, $kredensial);

        if (! $hasil['ok']) {
            return ['ok' => false, 'error' => $hasil['error'] ?? 'Feeder menolak data.'];
        }

        $idBaru = $this->ambilId($hasil['data'], (string) ($metode['kunci_id'] ?? 'id'));

        if ($idBaru !== null && $idBaru !== (string) $item->feeder_id) {
            $item->forceFill(['feeder_id' => $idBaru])->save();
        }

        return ['ok' => true, 'error' => null];
    }

    /**
     * Cocokkan data lama tanpa ID Feeder memakai kode prodi, NIM, NIDN, atau kode mata kuliah.
     *
     * @param  array{url:string, kode_pt:string, username:string, password:string}  $kredensial
     */
    public function petakanOtomatis(string $modul, array $kredensial): int
    {
        $metode = (array) config('feeder.metode.'.$modul, []);
        $fungsi = $metode['get'] ?? null;
        $kunciLokal = $metode['kunci_lokal'] ?? null;
        $kunciRemote = $metode['kunci_remote'] ?? null;

        if (! $fungsi || ! $kunciLokal || ! $kunciRemote) {
            return 0;
        }

        try {
            $hasil = $this->client->panggil((string) $fungsi, [], $kredensial);
        } catch (Throwable) {
            return 0;
        }

        if (! $hasil['ok'] || ! is_array($hasil['data'])) {
            return 0;
        }

        $peta = [];

        foreach ($hasil['data'] as $baris) {
            if (! is_array($baris)) {
                continue;
            }

            $kunci = trim((string) ($baris[$kunciRemote] ?? ''));
            $id = $this->ambilId($baris, (string) ($metode['kunci_id'] ?? 'id'));

            if ($kunci !== '' && $id !== null) {
                $peta[$kunci] = $id;
            }
        }

        if ($peta === []) {
            return 0;
        }

        $diperbarui = 0;

        $this->queryModul($modul)
            ->whereNull('feeder_id')
            ->whereIn($kunciLokal, array_keys($peta))
            ->get()
            ->each(function (Model $item) use ($peta, $kunciLokal, &$diperbarui): void {
                $kunci = trim((string) $item->{$kunciLokal});

                if ($kunci !== '' && isset($peta[$kunci])) {
                    $item->forceFill(['feeder_id' => $peta[$kunci]])->save();
                    $diperbarui++;
                }
            });

        return $diperbarui;
    }

    private function queryModul(string $modul): Builder
    {
        return match ($modul) {
            'prodi' => Prodi::query(),
            'mahasiswa' => Mahasiswa::query()->with('prodi'),
            'dosen' => Dosen::query()->with('prodi'),
            'mata_kuliah' => MataKuliah::query()->with('prodi'),
            'kelas' => Kelas::query()->with(['mataKuliah.prodi', 'tahunAkademik', 'dosen']),
            'krs' => KrsItem::query()
                ->whereHas('krs', fn (Builder $q) => $q->where('status', 'disetujui'))
                ->with(['krs.mahasiswa', 'kelas.tahunAkademik', 'kelas.mataKuliah']),
            'nilai' => KrsItem::query()
                ->whereHas('krs', fn (Builder $q) => $q->where('status', 'disetujui'))
                ->with(['krs.mahasiswa', 'kelas.tahunAkademik', 'kelas.komponenNilai', 'kelas.mataKuliah']),
            'lulusan' => Mahasiswa::query()->with('prodi')->where('status', 'lulus'),
            default => throw new RuntimeException('Modul Feeder tidak dikenal: '.$modul),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadItem(string $modul, Model $item): array
    {
        return match ($modul) {
            'prodi' => [
                $this->field('prodi', 'kode_prodi', 'kode_program_studi') => (string) $item->kode_prodi,
                $this->field('prodi', 'nama', 'nama_program_studi') => (string) $item->nama,
                $this->field('prodi', 'jenjang', 'id_jenjang_pendidikan') => (string) $item->jenjang,
                $this->field('prodi', 'status', 'status') => 'A',
            ],
            'mahasiswa' => [
                $this->field('mahasiswa', 'nim', 'nim') => (string) $item->nim,
                $this->field('mahasiswa', 'nama', 'nama_mahasiswa') => (string) $item->nama,
                $this->field('mahasiswa', 'jenis_kelamin', 'jenis_kelamin') => (string) $item->jenis_kelamin,
                $this->field('mahasiswa', 'tanggal_lahir', 'tanggal_lahir') => $item->tanggal_lahir?->toDateString(),
                $this->field('mahasiswa', 'prodi', 'id_prodi') => $this->wajibFeederId($item->prodi, 'Program studi '.($item->prodi?->kode_prodi ?? '-')),
                $this->field('mahasiswa', 'angkatan', 'angkatan') => (string) $item->angkatan,
                $this->field('mahasiswa', 'email', 'email') => (string) ($item->email ?? ''),
                $this->field('mahasiswa', 'no_hp', 'telepon') => (string) ($item->no_hp ?? ''),
                $this->field('mahasiswa', 'status', 'status_mahasiswa') => $this->statusMahasiswa((string) $item->status),
            ],
            'dosen' => [
                $this->field('dosen', 'nidn', 'nidn') => (string) $item->nidn,
                $this->field('dosen', 'nama', 'nama_dosen') => (string) $item->nama,
                $this->field('dosen', 'email', 'email') => (string) ($item->email ?? ''),
                $this->field('dosen', 'tanggal_lahir', 'tanggal_lahir') => $item->tanggal_lahir?->toDateString(),
                $this->field('dosen', 'prodi', 'id_prodi') => $this->wajibFeederId($item->prodi, 'Program studi '.($item->prodi?->kode_prodi ?? '-')),
                $this->field('dosen', 'status', 'status') => $item->status === 'aktif' ? 'A' : 'N',
            ],
            'mata_kuliah' => [
                $this->field('mata_kuliah', 'kode', 'kode_mata_kuliah') => (string) $item->kode,
                $this->field('mata_kuliah', 'nama', 'nama_mata_kuliah') => (string) $item->nama,
                $this->field('mata_kuliah', 'sks', 'sks_mata_kuliah') => (string) $item->sks,
                $this->field('mata_kuliah', 'prodi', 'id_prodi') => $this->wajibFeederId($item->prodi, 'Program studi '.($item->prodi?->kode_prodi ?? '-')),
            ],
            'kelas' => [
                $this->field('kelas', 'mata_kuliah', 'id_mata_kuliah') => $this->wajibFeederId($item->mataKuliah, 'Mata kuliah '.($item->mataKuliah?->kode ?? '-')),
                $this->field('kelas', 'tahun_akademik', 'id_semester') => $this->wajibFeederId($item->tahunAkademik, 'Tahun akademik '.($item->tahunAkademik?->label ?? '-')),
                $this->field('kelas', 'dosen', 'id_dosen') => $this->wajibFeederId($item->dosen, 'Dosen '.($item->dosen?->nidn ?? '-')),
                $this->field('kelas', 'kode_kelas', 'kode_kelas') => (string) $item->kode_kelas,
                $this->field('kelas', 'nama_kelas', 'nama_kelas') => trim(($item->mataKuliah?->nama ?? 'Kelas').' - '.$item->kode_kelas),
                $this->field('kelas', 'kuota', 'kuota') => (string) $item->kapasitas,
            ],
            'krs' => $this->payloadKrs($item),
            'nilai' => $this->payloadNilai($item),
            'lulusan' => [
                $this->field('lulusan', 'mahasiswa', 'id_mahasiswa') => $this->wajibFeederId($item, 'Mahasiswa '.($item->nim ?? '-')),
                $this->field('lulusan', 'prodi', 'id_prodi') => $this->wajibFeederId($item->prodi, 'Program studi '.($item->prodi?->kode_prodi ?? '-')),
                $this->field('lulusan', 'tanggal_lulus', 'tanggal_lulus') => ($item->updated_at ?? now())->toDateString(),
            ],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadKrs(KrsItem $item): array
    {
        $krs = $item->krs;
        $kelas = $item->kelas;
        $mahasiswa = $krs?->mahasiswa;

        return [
            $this->field('krs', 'mahasiswa', 'id_mahasiswa') => $this->wajibFeederId($mahasiswa, 'Mahasiswa '.($mahasiswa?->nim ?? '-')),
            $this->field('krs', 'kelas', 'id_kelas_kuliah') => $this->wajibFeederId($kelas, 'Kelas '.($kelas?->kode_kelas ?? '-')),
            $this->field('krs', 'tahun_akademik', 'id_semester') => $this->wajibFeederId($kelas?->tahunAkademik, 'Tahun akademik '.($kelas?->tahunAkademik?->label ?? '-')),
            $this->field('krs', 'status', 'status') => 'A',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadNilai(KrsItem $item): array
    {
        $krs = $item->krs;
        $kelas = $item->kelas;
        $mahasiswa = $krs?->mahasiswa;

        if (! $kelas || ! $mahasiswa) {
            throw new RuntimeException('Data KRS, kelas, atau mahasiswa tidak lengkap.');
        }

        $nilaiAkhir = $this->penilaian->nilaiAkhir($kelas, $mahasiswa);
        $batas = $this->penilaian->hurufMutu($nilaiAkhir);

        if ($nilaiAkhir === null || $batas === null) {
            throw new RuntimeException('Nilai belum lengkap untuk NIM '.$mahasiswa->nim.' di kelas '.($kelas->mataKuliah?->kode ?? '-').'.');
        }

        return [
            $this->field('nilai', 'kelas', 'id_kelas_kuliah') => $this->wajibFeederId($kelas, 'Kelas '.($kelas->kode_kelas ?? '-')),
            $this->field('nilai', 'mahasiswa', 'id_mahasiswa') => $this->wajibFeederId($mahasiswa, 'Mahasiswa '.$mahasiswa->nim),
            $this->field('nilai', 'tahun_akademik', 'id_semester') => $this->wajibFeederId($kelas->tahunAkademik, 'Tahun akademik '.($kelas->tahunAkademik?->label ?? '-')),
            $this->field('nilai', 'nilai_angka', 'nilai_angka') => (string) $nilaiAkhir,
            $this->field('nilai', 'nilai_huruf', 'nilai_huruf') => (string) $batas->huruf,
            $this->field('nilai', 'nilai_indeks', 'nilai_indeks') => (string) $batas->bobot_ipk,
        ];
    }

    private function wajibFeederId(?Model $model, string $nama): string
    {
        if ($model === null) {
            throw new RuntimeException($nama.' tidak ditemukan.');
        }

        $id = trim((string) ($model->feeder_id ?? ''));

        if ($id === '') {
            throw new RuntimeException($nama.' belum punya ID Feeder. Sinkron modul terkait dulu atau isi ID manual.');
        }

        return $id;
    }

    private function statusMahasiswa(string $status): string
    {
        $peta = (array) config('feeder.status_mahasiswa', [
            'aktif' => 'A',
            'cuti' => 'C',
            'lulus' => 'L',
            'doa' => 'D',
        ]);

        return (string) ($peta[$status] ?? 'A');
    }

    /**
     * Nama field payload Feeder untuk modul dan kunci tertentu.
     */
    private function field(string $modul, string $kunci, string $bawaan): string
    {
        return (string) config('feeder.field.'.$modul.'.'.$kunci, $bawaan);
    }

    private function labelItem(string $modul, Model $item): string
    {
        return match ($modul) {
            'prodi' => 'Prodi '.$item->kode_prodi,
            'mahasiswa' => 'Mahasiswa '.$item->nim.' ('.$item->nama.')',
            'dosen' => 'Dosen '.$item->nidn.' ('.$item->nama.')',
            'mata_kuliah' => 'Mata kuliah '.$item->kode,
            'kelas' => 'Kelas '.($item->mataKuliah?->kode ?? 'MK').' - '.$item->kode_kelas,
            'krs', 'nilai' => ucfirst($modul).' NIM '.($item->krs?->mahasiswa?->nim ?? '-').' - '.($item->kelas?->mataKuliah?->kode ?? '-'),
            'lulusan' => 'Lulusan '.$item->nim.' ('.$item->nama.')',
            default => ucfirst($modul).' #'.$item->getKey(),
        };
    }

    private function ambilId(mixed $data, string $kunciId): ?string
    {
        if (is_scalar($data)) {
            $teks = trim((string) $data);

            return $teks !== '' ? $teks : null;
        }

        if (! is_array($data)) {
            return null;
        }

        foreach ([$kunciId, 'id'] as $kunci) {
            if (isset($data[$kunci]) && is_scalar($data[$kunci]) && trim((string) $data[$kunci]) !== '') {
                return trim((string) $data[$kunci]);
            }
        }

        if (isset($data[0]) && is_array($data[0])) {
            return $this->ambilId($data[0], $kunciId);
        }

        return null;
    }

    /**
     * Status siap sinkron untuk nilai hasil pengakuan MBKM dan RPL. Hanya
     * informasi kesiapan data lokal; tidak ada panggilan API Feeder baru.
     *
     * @return array{mbkm:int, rpl:int, ada:bool}
     */
    public function siapSinkronPengakuan(): array
    {
        $mbkm = MbkmKonversi::query()
            ->where('status', 'disetujui')
            ->whereNotNull('nilai_huruf')
            ->count();

        $rpl = RplMataKuliah::query()
            ->where('rekomendasi', 'lulus')
            ->whereNotNull('nilai_huruf')
            ->whereHas('pengajuan', fn (Builder $query) => $query->where('status', 'disetujui'))
            ->count();

        return [
            'mbkm' => $mbkm,
            'rpl' => $rpl,
            'ada' => ($mbkm + $rpl) > 0,
        ];
    }

    public function tahunAkademik(): Builder
    {
        return TahunAkademik::query();
    }
}
