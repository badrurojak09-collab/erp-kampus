<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    /**
     * Kolom yang tidak boleh ikut tercatat di audit log.
     *
     * @var array<int, string>
     */
    private const SENSITIF = [
        'password',
        'remember_token',
        'token',
        'token_verifikasi',
        'feeder_password',
        'google_drive_kredensial',
        'private_key',
        'secret',
        'email_verified_at',
    ];

    /**
     * Tulis satu baris audit log per perubahan.
     *
     * @param  array<string, mixed>|null  $lama
     * @param  array<string, mixed>|null  $baru
     */
    public function catat(string $aksi, string $modelType, int|string|null $modelId, ?array $lama, ?array $baru): void
    {
        try {
            AuditLog::create([
                'user_id' => auth()->id(),
                'aksi' => mb_substr($aksi, 0, 60),
                'model_type' => mb_substr($modelType, 0, 150),
                'model_id' => is_numeric($modelId) ? (int) $modelId : null,
                'data_lama' => $this->bersihkan($lama),
                'data_baru' => $this->bersihkan($baru),
                'ip_address' => request()?->ip(),
                'user_agent' => mb_substr((string) (request()?->userAgent() ?? ''), 0, 255) ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Audit log tidak boleh menggagalkan proses utama.
        }
    }

    /**
     * @param  array<string, mixed>|null  $data
     * @return array<string, mixed>|null
     */
    public function bersihkan(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $hasil = [];

        foreach ($data as $kunci => $nilai) {
            if (is_string($kunci) && in_array(strtolower($kunci), self::SENSITIF, true)) {
                continue;
            }

            if (is_string($kunci) && str_contains(strtolower($kunci), 'password')) {
                continue;
            }

            if ($nilai instanceof Model) {
                $hasil[$kunci] = $nilai->getKey();
            } elseif (is_array($nilai)) {
                $hasil[$kunci] = $this->bersihkan($nilai);
            } elseif (is_object($nilai) && method_exists($nilai, '__toString')) {
                $hasil[$kunci] = (string) $nilai;
            } elseif (is_bool($nilai) || is_int($nilai) || is_float($nilai) || is_null($nilai)) {
                $hasil[$kunci] = $nilai;
            } else {
                $hasil[$kunci] = mb_substr((string) $nilai, 0, 1000);
            }
        }

        return $hasil;
    }

    /**
     * Ambil hanya atribut yang berubah dari model.
     *
     * @param  array<int, string>  $kolom
     * @return array<string, mixed>
     */
    public function perubahan(Model $model, array $kolom): array
    {
        $hasil = [];

        foreach ($kolom as $nama) {
            if ($model->wasChanged($nama) || $model->isDirty($nama)) {
                $asli = $model->getOriginal($nama);
                $hasil[$nama] = $asli instanceof \DateTimeInterface ? $asli->format('Y-m-d H:i:s') : $asli;
            }
        }

        return $hasil;
    }

    /**
     * Ambil nilai baru dari kolom yang berubah.
     *
     * @param  array<int, string>  $kolom
     * @return array<string, mixed>
     */
    public function nilaiBaru(Model $model, array $kolom): array
    {
        $hasil = [];

        foreach ($kolom as $nama) {
            if ($model->wasChanged($nama) || $model->isDirty($nama)) {
                $nilai = $model->getAttribute($nama);
                $hasil[$nama] = $nilai instanceof \DateTimeInterface ? $nilai->format('Y-m-d H:i:s') : $nilai;
            }
        }

        return $hasil;
    }
}
