<?php

namespace App\Services;

use App\Models\AkreditasiBorang;
use App\Models\AmiChecklistButir;
use App\Models\AmiInstrumen;
use App\Models\MasterMutu;
use App\Models\Prodi;
use App\Models\SpmiStandar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;

class SpmiImporService
{
    public const JENIS = [
        'standar' => 'Standar Mutu + Indikator',
        'checklist' => 'Butir Checklist AMI',
        'borang' => 'Daftar Borang/LED',
        'master' => 'Master Data Acuan',
    ];

    public const KOLOM = [
        'standar' => ['kode_standar', 'nama_standar', 'kategori', 'pernyataan', 'dasar_hukum', 'tahun_berlaku', 'aktif', 'kode_indikator', 'pernyataan_indikator', 'target', 'satuan', 'dasar_hukum_indikator'],
        'checklist' => ['periode', 'kode', 'standar_kode', 'indikator_kode', 'pertanyaan', 'jenis_jawaban', 'jawaban_kode', 'skala_min', 'skala_max', 'satuan', 'bobot', 'wajib_bukti', 'urutan', 'aktif', 'dasar_hukum'],
        'borang' => ['nama', 'jenis', 'prodi_kode', 'keterangan', 'dasar_hukum'],
        'master' => ['jenis', 'kode', 'nama', 'nilai', 'urutan', 'aktif', 'catatan', 'dasar_hukum'],
    ];

    /**
     * @return array{header: array<int, string>, baris: array<int, array<string, mixed>>}
     */
    public function dataEkspor(string $jenis): array
    {
        $header = self::KOLOM[$jenis] ?? [];
        $baris = [];

        match ($jenis) {
            'standar' => $this->eksporStandar($baris),
            'checklist' => $this->eksporChecklist($baris),
            'borang' => $this->eksporBorang($baris),
            'master' => $this->eksporMaster($baris),
            default => null,
        };

        return ['header' => $header, 'baris' => $baris];
    }

    /**
     * @param  array<int, array<string, mixed>>  $baris
     */
    private function eksporStandar(array &$baris): void
    {
        $standar = SpmiStandar::with('indikator')->orderBy('nomor_urut')->orderBy('kode')->get();

        foreach ($standar as $item) {
            $indikator = $item->indikator->isNotEmpty() ? $item->indikator : collect([null]);

            foreach ($indikator as $ind) {
                $baris[] = [
                    'kode_standar' => $item->kode,
                    'nama_standar' => $item->nama,
                    'kategori' => $item->kategori,
                    'pernyataan' => $item->pernyataan,
                    'dasar_hukum' => $item->dasar_hukum ?? '',
                    'tahun_berlaku' => $item->tahun_berlaku ?? '',
                    'aktif' => $item->is_aktif ? '1' : '0',
                    'kode_indikator' => $ind?->kode ?? '',
                    'pernyataan_indikator' => $ind?->pernyataan ?? '',
                    'target' => $ind?->target ?? '',
                    'satuan' => $ind?->satuan ?? '',
                    'dasar_hukum_indikator' => $ind?->dasar_hukum ?? '',
                ];
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $baris
     */
    private function eksporChecklist(array &$baris): void
    {
        $butir = AmiChecklistButir::with(['periode', 'standar', 'indikator', 'jawabanMaster'])->orderBy('periode_id')->orderBy('urutan')->orderBy('id')->get();

        foreach ($butir as $item) {
            $baris[] = [
                'periode' => $item->periode?->nama ?? '',
                'kode' => $item->kode ?? '',
                'standar_kode' => $item->standar?->kode ?? '',
                'indikator_kode' => $item->indikator?->kode ?? '',
                'pertanyaan' => $item->pertanyaan,
                'jenis_jawaban' => $item->jenis_jawaban,
                'jawaban_kode' => $item->jawabanMaster?->kode ?? '',
                'skala_min' => $item->skala_min ?? '',
                'skala_max' => $item->skala_max ?? '',
                'satuan' => $item->satuan ?? '',
                'bobot' => (string) (float) $item->bobot,
                'wajib_bukti' => $item->wajib_bukti ? '1' : '0',
                'urutan' => $item->urutan,
                'aktif' => $item->is_aktif ? '1' : '0',
                'dasar_hukum' => $item->dasar_hukum ?? '',
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $baris
     */
    private function eksporBorang(array &$baris): void
    {
        foreach (AkreditasiBorang::with('prodi')->orderBy('prodi_id')->orderBy('id')->get() as $item) {
            $baris[] = [
                'nama' => $item->nama,
                'jenis' => $item->jenis,
                'prodi_kode' => $item->prodi?->kode_prodi ?? '',
                'keterangan' => $item->keterangan ?? '',
                'dasar_hukum' => $item->dasar_hukum ?? '',
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $baris
     */
    private function eksporMaster(array &$baris): void
    {
        foreach (MasterMutu::orderBy('jenis')->orderBy('urutan')->orderBy('id')->get() as $item) {
            $baris[] = [
                'jenis' => $item->jenis,
                'kode' => $item->kode,
                'nama' => $item->nama,
                'nilai' => $item->nilai !== null ? (string) (float) $item->nilai : '',
                'urutan' => $item->urutan,
                'aktif' => $item->is_aktif ? '1' : '0',
                'catatan' => $item->catatan ?? '',
                'dasar_hukum' => $item->dasar_hukum ?? '',
            ];
        }
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function baca(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'json') {
            return $this->bacaJson($file);
        }

        if ($ext === 'csv' || $ext === 'txt') {
            return $this->bacaCsv($file);
        }

        if (in_array($ext, ['xlsx', 'xls'], true)) {
            return $this->bacaXlsx($file);
        }

        throw new RuntimeException('Format berkas harus XLSX, CSV, atau JSON.');
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function bacaJson(UploadedFile $file): array
    {
        $data = json_decode((string) file_get_contents($file->getRealPath()), true);

        if (is_array($data) && isset($data['data']) && is_array($data['data'])) {
            $data = $data['data'];
        }

        if (! is_array($data)) {
            throw new RuntimeException('Berkas JSON tidak valid.');
        }

        $hasil = [];

        foreach ($data as $baris) {
            if (is_array($baris)) {
                $hasil[] = array_map(fn ($nilai) => is_scalar($nilai) || $nilai === null ? (string) $nilai : json_encode($nilai), $baris);
            }
        }

        return $hasil;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function bacaCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if (! $handle) {
            throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        }

        $header = fgetcsv($handle, 0, ';', '"', '');
        $pemisah = ';';

        if ($header !== false && count($header) <= 1) {
            rewind($handle);
            $header = fgetcsv($handle, 0, ',', '"', '');
            $pemisah = ',';
        }

        if ($header === false) {
            fclose($handle);

            return [];
        }

        $header = array_map(fn ($kolom) => strtolower(trim((string) $kolom, "\xEF\xBB\xBF \t\n\r\0\x0B")), $header);
        $hasil = [];

        while (($baris = fgetcsv($handle, 0, $pemisah, '"', '')) !== false) {
            if ($baris === [null] || implode('', array_map('trim', $baris)) === '') {
                continue;
            }

            $item = [];

            foreach ($header as $i => $kolom) {
                $item[$kolom] = trim((string) ($baris[$i] ?? ''));
            }

            $hasil[] = $item;
        }

        fclose($handle);

        return $hasil;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function bacaXlsx(UploadedFile $file): array
    {
        $reader = new XlsxReader;
        $reader->open($file->getRealPath());
        $hasil = [];
        $header = null;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $nilai = array_map(function ($sel) {
                    if ($sel instanceof \DateTimeInterface) {
                        return $sel->format('Y-m-d');
                    }

                    return is_scalar($sel) || $sel === null ? (string) $sel : '';
                }, $row->toArray());

                if ($header === null) {
                    $header = array_map(fn ($kolom) => strtolower(trim($kolom)), $nilai);

                    continue;
                }

                if (implode('', array_map('trim', $nilai)) === '') {
                    continue;
                }

                $item = [];

                foreach ($header as $i => $kolom) {
                    if ($kolom !== '') {
                        $item[$kolom] = trim((string) ($nilai[$i] ?? ''));
                    }
                }

                $hasil[] = $item;
            }

            break;
        }

        $reader->close();

        return $hasil;
    }

    /**
     * @return array{berhasil:int, gagal:int, rincian:array<int, array{baris:int, status:string, pesan:string}>}
     */
    public function impor(string $jenis, UploadedFile $file, ?int $periodeId = null, ?int $prodiId = null): array
    {
        $baris = $this->baca($file);
        $hasil = ['berhasil' => 0, 'gagal' => 0, 'rincian' => []];

        foreach ($baris as $i => $data) {
            $nomor = $i + 1;
            $pesan = match ($jenis) {
                'standar' => $this->imporStandar($data),
                'checklist' => $this->imporChecklist($data, $periodeId),
                'borang' => $this->imporBorang($data, $prodiId),
                'master' => $this->imporMaster($data),
                default => 'Jenis impor tidak dikenal.',
            };

            if ($pesan === null) {
                $hasil['berhasil']++;
                $hasil['rincian'][] = ['baris' => $nomor, 'status' => 'berhasil', 'pesan' => 'Data disimpan.'];
            } else {
                $hasil['gagal']++;
                $hasil['rincian'][] = ['baris' => $nomor, 'status' => 'gagal', 'pesan' => $pesan];
            }
        }

        return $hasil;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function imporStandar(array $data): ?string
    {
        $kategori = trim((string) ($data['kategori'] ?? ''));
        $kategoriOpsi = SpmiStandar::opsiKategori();
        $kategoriValid = array_keys($kategoriOpsi);

        $validator = Validator::make($data, [
            'kode_standar' => ['required', 'string', 'max:30'],
            'nama_standar' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', Rule::in($kategoriValid)],
            'pernyataan' => ['nullable', 'string', 'max:5000'],
            'tahun_berlaku' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'kode_indikator' => ['nullable', 'string', 'max:30'],
            'pernyataan_indikator' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'kode_standar' => 'kode standar',
            'nama_standar' => 'nama standar',
        ]);

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        if (trim((string) ($data['kode_indikator'] ?? '')) !== '' && trim((string) ($data['pernyataan_indikator'] ?? '')) === '') {
            return 'Pernyataan indikator wajib diisi bila kode indikator diisi.';
        }

        $standar = SpmiStandar::updateOrCreate(
            ['kode' => trim($data['kode_standar'])],
            [
                'nama' => trim($data['nama_standar']),
                'kategori' => $kategori !== '' ? $kategori : 'lainnya',
                'pernyataan' => trim((string) ($data['pernyataan'] ?? '')) ?: trim($data['nama_standar']),
                'dasar_hukum' => trim((string) ($data['dasar_hukum'] ?? '')) ?: null,
                'tahun_berlaku' => ($data['tahun_berlaku'] ?? '') !== '' ? (int) $data['tahun_berlaku'] : null,
                'is_aktif' => $this->keBool($data['aktif'] ?? '1'),
            ],
        );

        $pernyataanIndikator = trim((string) ($data['pernyataan_indikator'] ?? ''));

        if ($pernyataanIndikator !== '') {
            $kodeIndikator = trim((string) ($data['kode_indikator'] ?? ''));
            $kunci = $kodeIndikator !== '' ? ['standar_id' => $standar->id, 'kode' => $kodeIndikator] : ['standar_id' => $standar->id, 'pernyataan' => $pernyataanIndikator];

            $standar->indikator()->updateOrCreate($kunci, [
                'kode' => $kodeIndikator !== '' ? $kodeIndikator : null,
                'pernyataan' => $pernyataanIndikator,
                'target' => trim((string) ($data['target'] ?? '')) ?: null,
                'satuan' => trim((string) ($data['satuan'] ?? '')) ?: null,
                'dasar_hukum' => trim((string) ($data['dasar_hukum_indikator'] ?? '')) ?: null,
            ]);
        }

        return null;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function imporChecklist(array $data, ?int $periodeId): ?string
    {
        $jenisJawaban = trim((string) ($data['jenis_jawaban'] ?? 'pilihan')) ?: 'pilihan';
        $jenisValid = array_keys(AmiChecklistButir::JENIS_JAWABAN);
        $standarKode = trim((string) ($data['standar_kode'] ?? ''));
        $indikatorKode = trim((string) ($data['indikator_kode'] ?? ''));
        $jawabanKode = trim((string) ($data['jawaban_kode'] ?? ''));
        $jawabanKodeValid = array_keys(AmiInstrumen::opsiJawaban());

        $validator = Validator::make(array_merge($data, ['jenis_jawaban' => $jenisJawaban]), [
            'pertanyaan' => ['required', 'string', 'max:3000'],
            'jenis_jawaban' => ['required', Rule::in($jenisValid)],
            'jawaban_kode' => ['nullable', Rule::in($jawabanKodeValid)],
            'skala_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'skala_max' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bobot' => ['nullable', 'numeric', 'min:0.01', 'max:999.99'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], [
            'pertanyaan' => 'pertanyaan checklist',
            'jenis_jawaban' => 'jenis jawaban',
        ]);

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        if ($jenisJawaban === 'skala') {
            $min = (int) ($data['skala_min'] ?? 1);
            $max = (int) ($data['skala_max'] ?? 5);

            if ($min >= $max) {
                return 'Skala minimum harus lebih kecil dari skala maksimum.';
            }
        }

        $standar = null;
        $indikator = null;

        if ($standarKode !== '') {
            $standar = SpmiStandar::where('kode', $standarKode)->first();

            if (! $standar) {
                return "Standar dengan kode {$standarKode} tidak ditemukan.";
            }

            if ($indikatorKode !== '') {
                $indikator = $standar->indikator()->where('kode', $indikatorKode)->first();

                if (! $indikator) {
                    return "Indikator {$indikatorKode} tidak ditemukan pada standar {$standarKode}.";
                }
            }
        } elseif ($indikatorKode !== '') {
            return 'Standar wajib diisi bila indikator diisi.';
        }

        $jawabanMasterId = null;

        if ($jenisJawaban === 'pilihan' && $jawabanKode !== '') {
            $jawabanMasterId = MasterMutu::where('jenis', 'jawaban_ami')->where('kode', $jawabanKode)->value('id');

            if (! $jawabanMasterId) {
                return "Pilihan jawaban {$jawabanKode} tidak ditemukan di master.";
            }
        }

        AmiChecklistButir::create([
            'periode_id' => $periodeId,
            'standar_id' => $standar?->id,
            'indikator_id' => $indikator?->id,
            'kode' => trim((string) ($data['kode'] ?? '')) ?: null,
            'pertanyaan' => trim($data['pertanyaan']),
            'jenis_jawaban' => $jenisJawaban,
            'jawaban_master_id' => $jawabanMasterId,
            'skala_min' => $jenisJawaban === 'skala' ? (int) ($data['skala_min'] ?? 1) : null,
            'skala_max' => $jenisJawaban === 'skala' ? (int) ($data['skala_max'] ?? 5) : null,
            'satuan' => trim((string) ($data['satuan'] ?? '')) ?: null,
            'bobot' => ($data['bobot'] ?? '') !== '' ? (float) $data['bobot'] : 1,
            'wajib_bukti' => $this->keBool($data['wajib_bukti'] ?? '0'),
            'urutan' => ($data['urutan'] ?? '') !== '' ? (int) $data['urutan'] : (AmiChecklistButir::where('periode_id', $periodeId)->max('urutan') + 1),
            'is_aktif' => $this->keBool($data['aktif'] ?? '1'),
            'dasar_hukum' => trim((string) ($data['dasar_hukum'] ?? '')) ?: null,
        ]);

        return null;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function imporBorang(array $data, ?int $prodiId): ?string
    {
        $jenisOpsi = AkreditasiBorang::opsiJenis();
        $validator = Validator::make($data, [
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(array_keys($jenisOpsi))],
        ], [], [
            'nama' => 'nama borang',
            'jenis' => 'jenis borang',
        ]);

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        $kodeProdi = trim((string) ($data['prodi_kode'] ?? ''));
        $prodiIdBaris = $prodiId;

        if ($kodeProdi !== '') {
            $prodi = Prodi::where('kode_prodi', $kodeProdi)->first();

            if (! $prodi) {
                return "Program studi dengan kode {$kodeProdi} tidak ditemukan.";
            }

            $prodiIdBaris = $prodi->id;
        }

        AkreditasiBorang::updateOrCreate(
            ['prodi_id' => $prodiIdBaris, 'nama' => trim($data['nama'])],
            [
                'jenis' => trim($data['jenis']),
                'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
                'dasar_hukum' => trim((string) ($data['dasar_hukum'] ?? '')) ?: null,
            ],
        );

        return null;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function imporMaster(array $data): ?string
    {
        $jenis = trim((string) ($data['jenis'] ?? ''));
        $validator = Validator::make(array_merge($data, ['jenis' => $jenis]), [
            'jenis' => ['required', Rule::in(array_keys(MasterMutu::JENIS))],
            'kode' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:150'],
            'nilai' => ['nullable', 'numeric'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], [
            'kode' => 'kode master',
            'nama' => 'nama master',
        ]);

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        MasterMutu::updateOrCreate(
            ['jenis' => $jenis, 'kode' => trim($data['kode'])],
            [
                'nama' => trim($data['nama']),
                'nilai' => ($data['nilai'] ?? '') !== '' ? (float) $data['nilai'] : null,
                'urutan' => ($data['urutan'] ?? '') !== '' ? (int) $data['urutan'] : 0,
                'is_aktif' => $this->keBool($data['aktif'] ?? '1'),
                'catatan' => trim((string) ($data['catatan'] ?? '')) ?: null,
                'dasar_hukum' => trim((string) ($data['dasar_hukum'] ?? '')) ?: null,
            ],
        );

        return null;
    }

    private function keBool(?string $nilai): bool
    {
        return in_array(strtolower(trim((string) $nilai)), ['1', 'true', 'ya', 'aktif', 'yes'], true);
    }
}
