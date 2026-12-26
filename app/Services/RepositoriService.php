<?php

namespace App\Services;

use App\Models\RepositoriKarya;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class RepositoriService
{
    public function parseDriveFileId(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (preg_match('#/file/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return $m[1];
        }

        if (preg_match('#[?&]id=([a-zA-Z0-9_-]+)#', $url, $m)) {
            return $m[1];
        }

        if (preg_match('#/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    public function klasifikasiLink(?string $url): array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return ['jenis' => null, 'file_id' => null, 'valid' => false, 'pesan' => 'Link tidak boleh kosong.'];
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return ['jenis' => null, 'file_id' => null, 'valid' => false, 'pesan' => 'Format URL tidak valid.'];
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return ['jenis' => null, 'file_id' => null, 'valid' => false, 'pesan' => 'URL harus diawali http:// atau https://.'];
        }

        $host = (string) parse_url($url, PHP_URL_HOST);

        if (str_contains($host, 'drive.google.com')) {
            if (str_contains($url, '/folders/') || str_contains($url, 'folder')) {
                return ['jenis' => 'gdrive', 'file_id' => null, 'valid' => false, 'pesan' => 'Link Google Drive folder tidak didukung. Gunakan link file.'];
            }

            $fileId = $this->parseDriveFileId($url);
            if ($fileId === null) {
                return ['jenis' => 'gdrive', 'file_id' => null, 'valid' => false, 'pesan' => 'ID file Google Drive tidak ditemukan pada link.'];
            }

            return ['jenis' => 'gdrive', 'file_id' => $fileId, 'valid' => true, 'pesan' => null];
        }

        return ['jenis' => 'biasa', 'file_id' => null, 'valid' => true, 'pesan' => 'Pratinjau di dalam aplikasi mungkin tidak tersedia untuk link ini.'];
    }

    public function simpanBerkas(UploadedFile $file, int $tahun): array
    {
        return app(UnggahanService::class)->simpan($file, 'repositori', $tahun);
    }

    public function ujiAksesLink(RepositoriKarya $karya): array
    {
        if ($karya->sumber_file !== 'link') {
            return ['ok' => true, 'pesan' => 'Berkas tersimpan di sistem.'];
        }

        if ($karya->link_jenis === 'gdrive' && $karya->link_file_id) {
            $konten = app(UnggahanService::class)->unduhDariDrive($karya->link_file_id);
            if ($konten === null) {
                return ['ok' => false, 'pesan' => 'Link Google Drive tidak dapat diakses. Pastikan berbagi "siapa saja yang punya link".'];
            }

            return ['ok' => true, 'pesan' => 'Link Google Drive dapat diakses.'];
        }

        if ($karya->link_url) {
            try {
                $response = Http::timeout(5)->head($karya->link_url);
                if ($response->successful() || $response->redirect()) {
                    return ['ok' => true, 'pesan' => 'Link dapat diakses (HTTP '.$response->status().').'];
                }

                return ['ok' => false, 'pesan' => 'Link mengembalikan HTTP '.$response->status().'.'];
            } catch (ConnectionException $e) {
                return ['ok' => false, 'pesan' => 'Link tidak dapat diakses: '.$e->getMessage()];
            }
        }

        return ['ok' => false, 'pesan' => 'Tidak ada link.'];
    }

    public function streamLokal(RepositoriKarya $karya): Response
    {
        $konten = null;
        if ($karya->file_path) {
            try {
                $konten = Storage::disk('unggahan')->get($karya->file_path);
            } catch (\Throwable $e) {
                $konten = null;
            }
        }

        abort_if($konten === null, 404);

        $mime = $karya->file_mime ?: 'application/octet-stream';

        return response($konten, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$karya->file_nama.'"',
        ]);
    }
}
