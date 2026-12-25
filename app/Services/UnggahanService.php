<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class UnggahanService
{
    public function __construct(private readonly GoogleDriveService $drive) {}

    public function driver(): string
    {
        return $this->gdriveAktif() ? 'gdrive' : 'lokal';
    }

    public function gdriveAktif(): bool
    {
        $pengaturan = PengaturanSistem::aktif();

        if (! (bool) ($pengaturan->unggahan_drive ?? false)) {
            return false;
        }

        return $this->drive->terkonfigurasi();
    }

    /**
     * Simpan berkas unggahan ke driver aktif.
     *
     * @return array{driver:string, path:?string, file_id:?string, url:?string, nama:string, mime:string, peringatan:?string, berhasil:bool}
     */
    public function simpan(UploadedFile $file, string $jenis = 'umum', ?int $tahun = null, array $opsi = []): array
    {
        $nama = (string) ($opsi['nama'] ?? $file->getClientOriginalName());
        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $tahun = $tahun ?? (int) now()->format('Y');
        $folder = trim($jenis, '/').'/'.$tahun;

        if ($this->gdriveAktif()) {
            try {
                $konten = (string) file_get_contents($file->getRealPath());
                $hasil = $this->drive->unggahKonten($konten, $nama, $mime);

                if (($hasil['ok'] ?? false) === true) {
                    return [
                        'driver' => 'gdrive',
                        'penyimpanan' => 'gdrive',
                        'path' => null,
                        'lokasi' => null,
                        'file_id' => $hasil['file_id'] ?? null,
                        'drive_id' => $hasil['file_id'] ?? null,
                        'url' => $hasil['url'] ?? null,
                        'drive_url' => $hasil['url'] ?? null,
                        'nama' => $nama,
                        'mime' => $mime,
                        'peringatan' => null,
                        'berhasil' => true,
                    ];
                }

                $peringatan = (string) ($hasil['pesan'] ?? 'Upload Google Drive gagal.');
            } catch (Throwable $e) {
                $peringatan = 'Upload Google Drive gagal: '.$e->getMessage();
            }

            // Fallback ke lokal.
            $path = $file->store($folder, 'unggahan');

            return [
                'driver' => 'lokal',
                'penyimpanan' => 'lokal',
                'path' => $path,
                'lokasi' => $path,
                'file_id' => null,
                'drive_id' => null,
                'url' => null,
                'drive_url' => null,
                'nama' => $nama,
                'mime' => $mime,
                'peringatan' => $peringatan,
                'berhasil' => true,
            ];
        }

        $path = $file->store($folder, 'unggahan');

        return [
            'driver' => 'lokal',
            'penyimpanan' => 'lokal',
            'path' => $path,
            'lokasi' => $path,
            'file_id' => null,
            'drive_id' => null,
            'url' => null,
            'drive_url' => null,
            'nama' => $nama,
            'mime' => $mime,
            'peringatan' => null,
            'berhasil' => true,
        ];
    }

    public function unggah(UploadedFile $file, string $jenis = 'umum', ?int $tahun = null, array $opsi = []): array
    {
        return $this->simpan($file, $jenis, $tahun, $opsi);
    }

    public function upload(UploadedFile $file, string $jenis = 'umum', ?int $tahun = null, array $opsi = []): array
    {
        return $this->simpan($file, $jenis, $tahun, $opsi);
    }

    public function simpanBerkas(UploadedFile $file, string $jenis = 'umum', ?int $tahun = null, array $opsi = []): array
    {
        return $this->simpan($file, $jenis, $tahun, $opsi);
    }

    public function unduhLokal(string $path): StreamedResponse
    {
        return Storage::disk('unggahan')->download($path);
    }

    public function hapusLokal(?string $path): void
    {
        if ($path && Storage::disk('unggahan')->exists($path)) {
            Storage::disk('unggahan')->delete($path);
        }
    }

    public function unduhDariDrive(string $fileId): ?string
    {
        return $this->drive->unduhKonten($fileId);
    }
}
