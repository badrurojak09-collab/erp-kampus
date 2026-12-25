<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use App\Models\SpmiDokumen;
use App\Models\Surat;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GoogleDriveService
{
    private ?string $tokenCache = null;

    /**
     * @return array{client_email:string, private_key:string, shared_drive_id:string}|null
     */
    public function konfigurasi(): ?array
    {
        $pengaturan = PengaturanSistem::aktif();

        if (empty($pengaturan->google_drive_kredensial)) {
            return null;
        }

        $data = json_decode((string) $pengaturan->google_drive_kredensial, true);

        if (! is_array($data) || empty($data['client_email']) || empty($data['private_key'])) {
            return null;
        }

        $driveId = trim((string) ($pengaturan->google_drive_shared_drive_id
            ?: config('google_drive.shared_drive_id')));

        if ($driveId === '') {
            return null;
        }

        return [
            'client_email' => (string) $data['client_email'],
            'private_key' => (string) $data['private_key'],
            'shared_drive_id' => $driveId,
        ];
    }

    public function terkonfigurasi(): bool
    {
        return $this->konfigurasi() !== null;
    }

    /**
     * @return array{ok:bool, pesan:string, nama?:string}
     */
    public function tesKoneksi(): array
    {
        $config = $this->konfigurasi();

        if ($config === null) {
            return ['ok' => false, 'pesan' => 'Google Drive belum dikonfigurasi.'];
        }

        try {
            $token = $this->token($config);

            if ($token === null) {
                return ['ok' => false, 'pesan' => 'Gagal mendapatkan token Google Drive. Periksa kunci service account.'];
            }

            $url = config('google_drive.api_base').'/drives/'.rawurlencode($config['shared_drive_id'])
                .'?supportsAllDrives=true&fields=id,name';

            $respons = Http::withToken($token)->timeout(20)->get($url);

            if (! $respons->successful()) {
                return ['ok' => false, 'pesan' => 'Token valid, tetapi shared drive tidak dapat diakses (HTTP '.$respons->status().').'];
            }

            $nama = (string) ($respons->json('name') ?? 'Erp Drive');

            return ['ok' => true, 'pesan' => 'Koneksi Google Drive berhasil: '.$nama.'.', 'nama' => $nama];
        } catch (Throwable $e) {
            return ['ok' => false, 'pesan' => 'Tes koneksi gagal: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok:bool, file_id?:string, url?:string, pesan?:string}
     */
    public function unggahKonten(string $konten, string $nama, string $mime, ?string $folderId = null): array
    {
        $config = $this->konfigurasi();

        if ($config === null) {
            return ['ok' => false, 'pesan' => 'Google Drive belum dikonfigurasi.'];
        }

        try {
            $token = $this->token($config);

            if ($token === null) {
                return ['ok' => false, 'pesan' => 'Gagal mendapatkan token Google Drive.'];
            }

            $boundary = 'erp-kampus-'.bin2hex(random_bytes(12));
            $metadata = json_encode([
                'name' => $nama,
                'parents' => [$folderId ?: $config['shared_drive_id']],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $body = '--'.$boundary."\r\n"
                ."Content-Type: application/json; charset=UTF-8\r\n\r\n"
                .$metadata."\r\n"
                .'--'.$boundary."\r\n"
                .'Content-Type: '.$mime."\r\n\r\n"
                .$konten."\r\n"
                .'--'.$boundary."--\r\n";

            $url = config('google_drive.upload_base')
                .'/files?uploadType=multipart&supportsAllDrives=true&fields=id,name,webViewLink';

            $respons = Http::withToken($token)
                ->withHeaders(['Content-Type' => 'multipart/related; boundary='.$boundary])
                ->withBody($body, 'multipart/related; boundary='.$boundary)
                ->timeout(30)
                ->post($url);

            if (! $respons->successful()) {
                return ['ok' => false, 'pesan' => 'Upload Google Drive gagal (HTTP '.$respons->status().').'];
            }

            $id = (string) ($respons->json('id') ?? '');

            if ($id === '') {
                return ['ok' => false, 'pesan' => 'Respons Google Drive tidak memuat ID berkas.'];
            }

            return [
                'ok' => true,
                'file_id' => $id,
                'url' => (string) ($respons->json('webViewLink') ?? 'https://drive.google.com/file/d/'.$id.'/view'),
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'pesan' => 'Upload Google Drive gagal: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok:bool, file_id?:string, url?:string, pesan?:string}
     */
    public function unggahBerkas(string $path, string $nama, string $mime): array
    {
        if ($this->konfigurasi() === null) {
            return ['ok' => false, 'pesan' => 'Google Drive belum dikonfigurasi.'];
        }

        if (! Storage::disk('unggahan')->exists($path)) {
            return ['ok' => false, 'pesan' => 'Berkas lokal tidak ditemukan.'];
        }

        return $this->unggahKonten(
            (string) Storage::disk('unggahan')->get($path),
            $nama,
            $mime,
        );
    }

    /**
     * @return array{ok:bool, file_id?:string, url?:string, pesan?:string}
     */
    public function unggahBerkasSurat(Surat $surat, string $kolom, string $path, string $nama, string $mime): array
    {
        $prefix = $kolom.'_';
        $hasil = $this->unggahBerkas($path, $nama, $mime);

        if ($hasil['ok']) {
            $surat->forceFill([
                $prefix.'penyimpanan' => 'drive',
                $prefix.'drive_id' => $hasil['file_id'],
                $prefix.'drive_url' => $hasil['url'],
                'penyimpanan' => 'drive',
            ])->save();
        } else {
            $surat->forceFill([
                $prefix.'penyimpanan' => 'lokal',
                $prefix.'drive_id' => null,
                $prefix.'drive_url' => null,
                'penyimpanan' => 'lokal',
            ])->save();
        }

        return $hasil;
    }

    /**
     * @return array{ok:bool, file_id?:string, url?:string, pesan?:string}
     */
    public function unggahBerkasSpmi(SpmiDokumen $dokumen, string $path, string $nama, string $mime): array
    {
        $hasil = $this->unggahBerkas($path, $nama, $mime);

        if ($hasil['ok']) {
            $dokumen->forceFill([
                'penyimpanan' => 'drive',
                'drive_file_id' => $hasil['file_id'],
                'drive_url' => $hasil['url'],
            ])->save();
        } else {
            $dokumen->forceFill([
                'penyimpanan' => 'lokal',
                'drive_file_id' => null,
                'drive_url' => null,
            ])->save();
        }

        return $hasil;
    }

    /**
     * Unggah dokumen lama yang belum ada di Google Drive.
     *
     * @return array{total:int, berhasil:int, gagal:int, dilewati:int, pesan:string}
     */
    public function unggahDokumenLama(): array
    {
        if ($this->konfigurasi() === null) {
            return [
                'total' => 0,
                'berhasil' => 0,
                'gagal' => 0,
                'dilewati' => 0,
                'pesan' => 'Google Drive belum dikonfigurasi.',
            ];
        }

        $total = 0;
        $berhasil = 0;
        $gagal = 0;
        $dilewati = 0;

        $surat = Surat::query()
            ->where(function ($query) {
                $query->where(function ($sub) {
                    $sub->whereNotNull('file_scan')->whereNull('file_scan_drive_id');
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('dokumen_pendukung')->whereNull('dokumen_pendukung_drive_id');
                });
            })
            ->get();

        foreach ($surat as $item) {
            foreach (['file_scan', 'dokumen_pendukung'] as $kolom) {
                $path = $item->{$kolom};

                if (empty($path) || ! empty($item->{$kolom.'_drive_id'})) {
                    continue;
                }

                $total++;
                $hasil = $this->unggahBerkasSurat(
                    $item,
                    $kolom,
                    $path,
                    basename($path),
                    $this->mimeDariNama($path),
                );

                if ($hasil['ok']) {
                    $berhasil++;
                } elseif (str_contains((string) ($hasil['pesan'] ?? ''), 'tidak ditemukan')) {
                    $dilewati++;
                } else {
                    $gagal++;
                }
            }
        }

        $dokumenSpmi = SpmiDokumen::query()
            ->whereNotNull('file')
            ->whereNull('drive_file_id')
            ->get();

        foreach ($dokumenSpmi as $dokumen) {
            $total++;
            $hasil = $this->unggahBerkasSpmi(
                $dokumen,
                $dokumen->file,
                basename($dokumen->file),
                $this->mimeDariNama($dokumen->file),
            );

            if ($hasil['ok']) {
                $berhasil++;
            } elseif (str_contains((string) ($hasil['pesan'] ?? ''), 'tidak ditemukan')) {
                $dilewati++;
            } else {
                $gagal++;
            }
        }

        return [
            'total' => $total,
            'berhasil' => $berhasil,
            'gagal' => $gagal,
            'dilewati' => $dilewati,
            'pesan' => 'Sinkron Google Drive selesai: '.$berhasil.' berhasil, '.$gagal.' gagal, '.$dilewati.' dilewati.',
        ];
    }

    /**
     * Unduh konten berkas dari Google Drive.
     */
    public function unduhKonten(string $fileId): ?string
    {
        $config = $this->konfigurasi();

        if ($config === null) {
            return null;
        }

        $token = $this->token($config);

        if ($token === null) {
            return null;
        }

        try {
            $url = config('google_drive.api_base').'/files/'.rawurlencode($fileId).'?alt=media&supportsAllDrives=true';
            $respons = Http::withToken($token)->timeout(60)->get($url);

            if (! $respons->successful()) {
                return null;
            }

            return $respons->body();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array{client_email:string, private_key:string, shared_drive_id:string}  $config
     */
    private function token(array $config): ?string
    {
        if ($this->tokenCache !== null) {
            return $this->tokenCache;
        }

        $jwt = $this->buatJwt($config);

        if ($jwt === null) {
            return null;
        }

        try {
            $respons = Http::asForm()->timeout(20)->post(config('google_drive.token_uri'), [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (! $respons->successful()) {
                return null;
            }

            $token = $respons->json('access_token');

            if (! is_string($token) || $token === '') {
                return null;
            }

            $this->tokenCache = $token;

            return $token;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array{client_email:string, private_key:string, shared_drive_id:string}  $config
     */
    private function buatJwt(array $config): ?string
    {
        $sekarang = time();

        $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url(json_encode([
            'iss' => $config['client_email'],
            'scope' => config('google_drive.scope'),
            'aud' => config('google_drive.token_uri'),
            'iat' => $sekarang,
            'exp' => $sekarang + 3600,
        ]));

        $input = $header.'.'.$claims;
        $kunci = openssl_pkey_get_private($config['private_key']);

        if ($kunci === false) {
            return null;
        }

        $tandaTangan = '';
        $berhasil = openssl_sign($input, $tandaTangan, $kunci, OPENSSL_ALGO_SHA256);

        if (! $berhasil) {
            return null;
        }

        return $input.'.'.$this->base64Url($tandaTangan);
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function mimeDariNama(string $nama): string
    {
        return match (strtolower(pathinfo($nama, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default => 'application/octet-stream',
        };
    }
}
