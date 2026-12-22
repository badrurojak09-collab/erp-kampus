<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Services\AnggotaPerpustakaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImporDataController extends Controller
{
    public const JENIS = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'mata-kuliah' => 'Mata Kuliah',
    ];

    private const KOLOM = [
        'mahasiswa' => ['nim', 'nama', 'prodi', 'angkatan', 'jenis_kelamin', 'tanggal_lahir', 'no_hp', 'email', 'status'],
        'dosen' => ['nidn', 'nama', 'prodi', 'jabatan_akademik', 'pendidikan_terakhir', 'status'],
        'mata-kuliah' => ['kode', 'nama', 'sks', 'semester', 'prodi', 'jenis'],
    ];

    private const CONTOH = [
        'mahasiswa' => [
            ['2026101', 'Contoh Mahasiswa Satu', 'TI', '2026', 'L', '2008-05-14', '081234567890', 'contoh1@mahasiswa.test', 'aktif'],
            ['2026102', 'Contoh Mahasiswa Dua', 'SI', '2026', 'P', '2008-09-02', '081234567891', 'contoh2@mahasiswa.test', 'aktif'],
        ],
        'dosen' => [
            ['0012345601', 'Contoh Dosen Satu', 'TI', 'Lektor', 'S2', 'aktif'],
            ['0012345602', 'Contoh Dosen Dua', 'SI', 'Asisten Ahli', 'S3', 'aktif'],
        ],
        'mata-kuliah' => [
            ['TI101', 'Contoh Mata Kuliah Satu', '3', '1', 'TI', 'wajib'],
            ['SI201', 'Contoh Mata Kuliah Dua', '2', '3', 'SI', 'pilihan'],
        ],
    ];

    public function index(): View
    {
        return view('master.impor.index', [
            'jenis' => self::JENIS,
            'hasil' => session('hasil_impor'),
        ]);
    }

    public function template(string $jenis): StreamedResponse
    {
        abort_unless(isset(self::KOLOM[$jenis]), 404);

        return response()->streamDownload(function () use ($jenis) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, self::KOLOM[$jenis], ';');

            foreach (self::CONTOH[$jenis] as $baris) {
                fputcsv($keluaran, $baris, ';');
            }

            fclose($keluaran);
        }, 'templat-impor-'.$jenis.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function proses(Request $request, string $jenis): RedirectResponse
    {
        abort_unless(isset(self::KOLOM[$jenis]), 404);

        $request->validate([
            'berkas' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [], ['berkas' => 'berkas CSV']);

        $berkas = $request->file('berkas');
        $handle = fopen($berkas->getRealPath(), 'r');

        if ($handle === false) {
            return back()->with('galat', 'Berkas tidak dapat dibaca.');
        }

        $barisPertama = (string) fgets($handle);
        rewind($handle);
        $pemisah = substr_count($barisPertama, ';') >= substr_count($barisPertama, ',') ? ';' : ',';

        $header = fgetcsv($handle, 0, $pemisah, '"', '');
        $header = array_map(fn ($kolom) => strtolower(trim((string) $kolom)), $header ?: []);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

        $kurang = array_diff(self::KOLOM[$jenis], $header);

        if ($kurang !== []) {
            fclose($handle);

            return back()->with('galat', 'Kolom wajib tidak ditemukan: '.implode(', ', $kurang).'.');
        }

        $prodi = Prodi::pluck('id', 'kode_prodi')->mapWithKeys(fn ($id, $kode) => [strtoupper((string) $kode) => $id]);

        $berhasil = 0;
        $gagal = [];
        $nomorBaris = 1;

        while (($baris = fgetcsv($handle, 0, $pemisah, '"', '')) !== false) {
            $nomorBaris++;

            if ($baris === [null] || implode('', array_map('trim', $baris)) === '') {
                continue;
            }

            $data = [];

            foreach ($header as $index => $kolom) {
                $data[$kolom] = trim((string) ($baris[$index] ?? ''));
            }

            try {
                $alasan = $this->prosesBaris($jenis, $data, $prodi);

                if ($alasan !== null) {
                    $gagal[] = ['baris' => $nomorBaris, 'alasan' => $alasan];
                } else {
                    $berhasil++;
                }
            } catch (\Throwable $e) {
                $gagal[] = ['baris' => $nomorBaris, 'alasan' => 'Gagal menyimpan: '.$e->getMessage()];
            }
        }

        fclose($handle);

        return redirect()
            ->route('master.impor.index')
            ->with('hasil_impor', [
                'jenis' => $jenis,
                'berhasil' => $berhasil,
                'gagal' => $gagal,
                'total' => $berhasil + count($gagal),
            ]);
    }

    /**
     * Kembalikan null bila baris berhasil, atau alasan kegagalan.
     *
     * @param  array<string, string>  $data
     * @param  Collection<string, int>  $prodi
     */
    private function prosesBaris(string $jenis, array $data, $prodi): ?string
    {
        return match ($jenis) {
            'mahasiswa' => $this->simpanMahasiswa($data, $prodi),
            'dosen' => $this->simpanDosen($data, $prodi),
            'mata-kuliah' => $this->simpanMataKuliah($data, $prodi),
        };
    }

    /**
     * @param  array<string, string>  $data
     * @param  Collection<string, int>  $prodi
     */
    private function simpanMahasiswa(array $data, $prodi): ?string
    {
        $validator = Validator::make($data, [
            'nim' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:100'],
            'prodi' => ['required', 'string'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tanggal_lahir' => ['required', 'date'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'status' => ['nullable', 'in:aktif,cuti,lulus,doa'],
        ]);

        if ($validator->fails()) {
            return implode(' ', $validator->errors()->all());
        }

        $prodiId = $prodi[strtoupper($data['prodi'])] ?? null;

        if ($prodiId === null) {
            return 'Kode prodi "'.$data['prodi'].'" tidak ditemukan.';
        }

        if (Mahasiswa::withTrashed()->where('nim', $data['nim'])->exists()) {
            return 'NIM '.$data['nim'].' sudah terdaftar.';
        }

        $mahasiswa = Mahasiswa::create([
            'nim' => $data['nim'],
            'nama' => $data['nama'],
            'prodi_id' => $prodiId,
            'angkatan' => (int) $data['angkatan'],
            'tanggal_masuk' => now()->toDateString(),
            'jenis_kelamin' => $data['jenis_kelamin'],
            'tanggal_lahir' => $data['tanggal_lahir'],
            'no_hp' => $data['no_hp'] !== '' ? $data['no_hp'] : null,
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'status' => $data['status'] !== '' ? $data['status'] : 'aktif',
        ]);

        app(AnggotaPerpustakaanService::class)->pastikanUntukMahasiswa($mahasiswa);

        return null;
    }

    /**
     * @param  array<string, string>  $data
     * @param  Collection<string, int>  $prodi
     */
    private function simpanDosen(array $data, $prodi): ?string
    {
        $validator = Validator::make($data, [
            'nidn' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'prodi' => ['required', 'string'],
            'jabatan_akademik' => ['nullable', 'string', 'max:50'],
            'pendidikan_terakhir' => ['required', 'in:S2,S3'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);

        if ($validator->fails()) {
            return implode(' ', $validator->errors()->all());
        }

        $prodiId = $prodi[strtoupper($data['prodi'])] ?? null;

        if ($prodiId === null) {
            return 'Kode prodi "'.$data['prodi'].'" tidak ditemukan.';
        }

        if (Dosen::withTrashed()->where('nidn', $data['nidn'])->exists()) {
            return 'NIDN '.$data['nidn'].' sudah terdaftar.';
        }

        $email = $data['email'] ?? '';
        $tanggalLahir = $data['tanggal_lahir'] ?? '';

        $dosen = Dosen::create([
            'nidn' => $data['nidn'],
            'nama' => $data['nama'],
            'email' => $email !== '' ? $email : null,
            'tanggal_lahir' => $tanggalLahir !== '' ? $tanggalLahir : null,
            'prodi_id' => $prodiId,
            'jabatan_akademik' => $data['jabatan_akademik'] !== '' ? $data['jabatan_akademik'] : null,
            'pendidikan_terakhir' => $data['pendidikan_terakhir'],
            'status' => $data['status'],
        ]);

        app(AnggotaPerpustakaanService::class)->pastikanUntukDosen($dosen);

        return null;
    }

    /**
     * @param  array<string, string>  $data
     * @param  Collection<string, int>  $prodi
     */
    private function simpanMataKuliah(array $data, $prodi): ?string
    {
        $validator = Validator::make($data, [
            'kode' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:100'],
            'sks' => ['required', 'integer', 'min:1', 'max:6'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'prodi' => ['required', 'string'],
            'jenis' => ['required', 'in:wajib,pilihan'],
        ]);

        if ($validator->fails()) {
            return implode(' ', $validator->errors()->all());
        }

        $prodiId = $prodi[strtoupper($data['prodi'])] ?? null;

        if ($prodiId === null) {
            return 'Kode prodi "'.$data['prodi'].'" tidak ditemukan.';
        }

        if (MataKuliah::withTrashed()->where('kode', $data['kode'])->exists()) {
            return 'Kode mata kuliah '.$data['kode'].' sudah terdaftar.';
        }

        MataKuliah::create([
            'kode' => $data['kode'],
            'nama' => $data['nama'],
            'sks' => (int) $data['sks'],
            'semester' => (int) $data['semester'],
            'prodi_id' => $prodiId,
            'jenis' => $data['jenis'],
        ]);

        return null;
    }
}
