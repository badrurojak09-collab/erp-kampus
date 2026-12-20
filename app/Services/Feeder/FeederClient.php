<?php

namespace App\Services\Feeder;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Klien PDDIKTI Feeder 3.x berbasis HTTP JSON (ws/live2.php).
 * Tanpa dependency tambahan, cukup Curl bawaan Laravel.
 */
class FeederClient implements FeederClientInterface
{
    /** @var array<string, string> */
    private array $tokenCache = [];

    public function tesKoneksi(array $kredensial): array
    {
        if (! $this->lengkap($kredensial)) {
            return ['ok' => false, 'pesan' => 'Konfigurasi PDDIKTI Feeder belum lengkap. Isi URL, kode PT, username, dan password.'];
        }

        $token = $this->token($kredensial);

        if ($token === null) {
            return ['ok' => false, 'pesan' => $this->pesanTokenTerakhir ?? 'Gagal mendapatkan token Feeder.'];
        }

        $fungsiTes = (string) config('feeder.metode.tes_koneksi', 'GetProdi');
        $hasil = $this->panggil($fungsiTes, [], $kredensial);

        if (! $hasil['ok']) {
            return ['ok' => false, 'pesan' => 'Token diterima, tetapi pengambilan data prodi gagal: '.$hasil['error']];
        }

        $jumlah = is_array($hasil['data']) ? count($hasil['data']) : 0;

        return [
            'ok' => true,
            'pesan' => 'Koneksi PDDIKTI Feeder berhasil. Token diterima, '.$jumlah.' program studi terbaca.',
        ];
    }

    public function panggil(string $fungsi, array $parameter, array $kredensial): array
    {
        if (! $this->lengkap($kredensial)) {
            return ['ok' => false, 'data' => null, 'error' => 'Konfigurasi PDDIKTI Feeder belum lengkap.'];
        }

        $token = $this->token($kredensial);

        if ($token === null) {
            return ['ok' => false, 'data' => null, 'error' => $this->pesanTokenTerakhir ?? 'Gagal mendapatkan token Feeder.'];
        }

        try {
            $respons = Http::timeout((int) config('feeder.timeout', 30))
                ->acceptJson()
                ->post($this->endpoint($kredensial['url']), array_merge([
                    'act' => $fungsi,
                    'token' => $token,
                ], $parameter));
        } catch (Throwable $e) {
            return ['ok' => false, 'data' => null, 'error' => 'Permintaan ke Feeder gagal: '.$e->getMessage()];
        }

        return $this->bacaRespons($respons, $fungsi);
    }

    private ?string $pesanTokenTerakhir = null;

    /**
     * @param  array{url:string, kode_pt:string, username:string, password:string}  $kredensial
     */
    private function token(array $kredensial): ?string
    {
        $kunci = $this->endpoint($kredensial['url']).'|'.$kredensial['username'].'|'.sha1($kredensial['password']);

        if (isset($this->tokenCache[$kunci])) {
            return $this->tokenCache[$kunci];
        }

        $this->pesanTokenTerakhir = null;

        try {
            $respons = Http::timeout((int) config('feeder.timeout', 30))
                ->acceptJson()
                ->post($this->endpoint($kredensial['url']), [
                    'act' => (string) config('feeder.metode.token', 'GetToken'),
                    'username' => $kredensial['username'],
                    'password' => $kredensial['password'],
                ]);
        } catch (Throwable $e) {
            $this->pesanTokenTerakhir = 'Tes koneksi Feeder gagal: '.$e->getMessage();

            return null;
        }

        $json = $respons->successful() ? $respons->json() : null;

        if (! is_array($json)) {
            $this->pesanTokenTerakhir = 'Feeder membalas HTTP '.$respons->status().'. Periksa URL endpoint.';

            return null;
        }

        $kode = $json['error_code'] ?? 0;

        if (! $this->kodeSukses($kode)) {
            $this->pesanTokenTerakhir = 'Login Feeder ditolak: '.$this->pesanError($json, 'GetToken');

            return null;
        }

        $token = $json['data']['token'] ?? $json['token'] ?? null;

        if (! is_string($token) || trim($token) === '') {
            $this->pesanTokenTerakhir = 'Respons GetToken tidak memuat token.';

            return null;
        }

        return $this->tokenCache[$kunci] = $token;
    }

    /**
     * @return array{ok:bool, data:mixed, error:?string}
     */
    private function bacaRespons(Response $respons, string $fungsi): array
    {
        if (! $respons->successful()) {
            return ['ok' => false, 'data' => null, 'error' => 'Feeder membalas HTTP '.$respons->status().' untuk '.$fungsi.'.'];
        }

        $json = $respons->json();

        if (! is_array($json)) {
            return ['ok' => false, 'data' => null, 'error' => 'Respons Feeder untuk '.$fungsi.' bukan JSON yang valid.'];
        }

        if (! array_key_exists('error_code', $json)) {
            return ['ok' => true, 'data' => $json['data'] ?? $json, 'error' => null];
        }

        if (! $this->kodeSukses($json['error_code'])) {
            return ['ok' => false, 'data' => null, 'error' => '['.$fungsi.'] '.$this->pesanError($json, $fungsi)];
        }

        return ['ok' => true, 'data' => $json['data'] ?? null, 'error' => null];
    }

    private function kodeSukses(mixed $kode): bool
    {
        return $kode === 0 || $kode === '0' || $kode === null || $kode === '';
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function pesanError(array $json, string $fungsi): string
    {
        $pesan = $json['error_desc'] ?? $json['error_message'] ?? $json['message'] ?? null;

        if (is_array($pesan)) {
            $pesan = implode('; ', array_map(
                fn ($item) => is_scalar($item) ? (string) $item : (string) json_encode($item),
                $pesan,
            ));
        }

        $teks = trim((string) $pesan);

        return $teks !== '' ? $teks : 'Feeder menolak permintaan '.$fungsi.' tanpa keterangan.';
    }

    /**
     * @param  array{url:string, kode_pt:string, username:string, password:string}  $kredensial
     */
    private function lengkap(array $kredensial): bool
    {
        return trim((string) ($kredensial['url'] ?? '')) !== ''
            && trim((string) ($kredensial['username'] ?? '')) !== ''
            && trim((string) ($kredensial['password'] ?? '')) !== '';
    }

    private function endpoint(string $url): string
    {
        $url = trim($url);

        if (str_ends_with(strtolower($url), '.php')) {
            return $url;
        }

        return rtrim($url, '/').'/ws/live2.php';
    }
}
