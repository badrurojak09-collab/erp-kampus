<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Surat;
use App\Models\SuratAuditLog;
use App\Models\SuratRevisi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SuratService
{
    public function ajukanMahasiswa(
        Mahasiswa $mahasiswa,
        User $pengguna,
        array $data,
        ?UploadedFile $dokumen = null,
        ?GoogleDriveService $drive = null,
        ?UnggahanService $unggahan = null,
    ): Surat {
        $surat = Surat::create([
            'jenis' => 'keluar',
            'kode_surat' => 'KET',
            'nomor_surat' => null,
            'tahun' => now()->year,
            'tanggal' => now()->toDateString(),
            'pengirim' => null,
            'tujuan' => $data['tujuan'],
            'perihal' => $data['perihal'],
            'sifat' => 'biasa',
            'status' => 'baru',
            'user_id' => $pengguna->id,
            'sumber' => 'mahasiswa',
            'mahasiswa_id' => $mahasiswa->id,
            'jenis_surat' => $data['jenis_surat'],
            'pengajuan_status' => 'menunggu',
            'versi' => 1,
        ]);

        if ($dokumen !== null) {
            if ($unggahan !== null && $unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($dokumen, 'surat-pengajuan', now()->year);
                $path = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $surat->forceFill(['dokumen_pendukung' => $path])->save();
                $surat->forceFill([
                    'dokumen_pendukung_penyimpanan' => $hasil['driver'],
                    'dokumen_pendukung_drive_id' => $hasil['drive_id'],
                    'dokumen_pendukung_drive_url' => $hasil['url'],
                    'penyimpanan' => $hasil['driver'],
                ])->save();
            } else {
                $path = $dokumen->store('surat-pengajuan', 'unggahan');

                if ($path !== false) {
                    $surat->forceFill(['dokumen_pendukung' => $path])->save();

                    if ($drive !== null) {
                        $drive->unggahBerkasSurat(
                            $surat,
                            'dokumen_pendukung',
                            $path,
                            $dokumen->getClientOriginalName(),
                            $dokumen->getMimeType() ?: 'application/octet-stream',
                        );
                    }
                }
            }
        }

        $this->catatAudit($surat, 'buat', $pengguna, 'Pengajuan surat mahasiswa dibuat.');

        return $surat->fresh();
    }

    public function setujui(Surat $surat, User $pengguna, ?string $catatan, PenomoranSuratService $penomoran): Surat
    {
        return DB::transaction(function () use ($surat, $pengguna, $catatan, $penomoran) {
            /** @var Surat $surat */
            $surat = Surat::query()->lockForUpdate()->findOrFail($surat->id);

            if ($surat->pengajuan_status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'pengajuan' => 'Pengajuan surat ini sudah diproses.',
                ]);
            }

            $tahun = (int) ($surat->tahun ?: now()->year);
            $nomor = $penomoran->nomorBerikutnya('KET', $tahun);

            $surat->update([
                'kode_surat' => 'KET',
                'nomor_urut' => $nomor['nomor_urut'],
                'nomor_surat' => $nomor['nomor_surat'],
                'tahun' => $tahun,
                'pengajuan_status' => 'disetujui',
                'catatan_verifikasi' => $catatan,
                'diverifikasi_oleh_id' => $pengguna->id,
                'diverifikasi_at' => now(),
                'diterbitkan_at' => now(),
                'token_verifikasi' => $this->tokenUnik(),
                'status' => 'selesai',
            ]);

            $this->catatAudit($surat, 'setujui', $pengguna, 'Pengajuan surat disetujui.', [
                'catatan' => $catatan,
            ]);
            $this->catatAudit($surat, 'terbit', $pengguna, 'Surat diterbitkan dengan nomor resmi.', [
                'nomor_surat' => $surat->nomor_surat,
            ]);

            return $surat->fresh();
        });
    }

    public function tolak(Surat $surat, User $pengguna, string $catatan): Surat
    {
        return DB::transaction(function () use ($surat, $pengguna, $catatan) {
            /** @var Surat $surat */
            $surat = Surat::query()->lockForUpdate()->findOrFail($surat->id);

            if ($surat->pengajuan_status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'pengajuan' => 'Pengajuan surat ini sudah diproses.',
                ]);
            }

            $surat->update([
                'pengajuan_status' => 'ditolak',
                'catatan_verifikasi' => $catatan,
                'diverifikasi_oleh_id' => $pengguna->id,
                'diverifikasi_at' => now(),
            ]);

            $this->catatAudit($surat, 'tolak', $pengguna, 'Pengajuan surat ditolak.', [
                'catatan' => $catatan,
            ]);

            return $surat->fresh();
        });
    }

    public function batalkan(Surat $surat, User $pengguna): Surat
    {
        if ($surat->pengajuan_status !== 'menunggu') {
            throw ValidationException::withMessages([
                'pengajuan' => 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.',
            ]);
        }

        $surat->update(['pengajuan_status' => 'dibatalkan']);
        $this->catatAudit($surat, 'batal', $pengguna, 'Pengajuan surat dibatalkan oleh mahasiswa.');

        return $surat->fresh();
    }

    /**
     * Perbarui surat. Surat yang sudah terbit tidak ditimpa diam-diam:
     * perubahan isi dicatat sebagai revisi berversi.
     */
    public function perbarui(
        Surat $surat,
        array $data,
        User $pengguna,
        bool $catatRevisi = true,
        ?string $catatan = null,
    ): Surat {
        if (! $surat->sudahTerbit()) {
            $surat->update($data);
            $this->catatAudit($surat, 'ubah', $pengguna, 'Data surat diperbarui.');

            return $surat->fresh();
        }

        $kolomIsi = ['tanggal', 'pengirim', 'tujuan', 'perihal', 'sifat', 'lampiran', 'file_scan'];
        $sebelum = [];
        $sesudah = [];
        $perubahan = [];

        foreach ($kolomIsi as $kolom) {
            $nilaiLama = $surat->{$kolom};
            $nilaiBaru = array_key_exists($kolom, $data) ? $data[$kolom] : $nilaiLama;

            if ($kolom === 'tanggal') {
                $nilaiLama = $nilaiLama?->format('Y-m-d');
                $nilaiBaru = $nilaiBaru ? Carbon::parse($nilaiBaru)->format('Y-m-d') : $nilaiBaru;
            }

            if ((string) $nilaiLama !== (string) $nilaiBaru) {
                $sebelum[$kolom] = $nilaiLama;
                $sesudah[$kolom] = $nilaiBaru;
                $perubahan[$kolom] = ['sebelum' => $nilaiLama, 'sesudah' => $nilaiBaru];
            }
        }

        if (! $catatRevisi || $perubahan === []) {
            return $surat;
        }

        return DB::transaction(function () use ($surat, $data, $pengguna, $sebelum, $sesudah, $perubahan, $catatan) {
            $versiBaru = max(1, (int) $surat->versi) + 1;

            $surat->update(array_merge($data, [
                'versi' => $versiBaru,
                'nomor_surat' => $surat->nomor_surat,
                'nomor_urut' => $surat->nomor_urut,
                'kode_surat' => $surat->kode_surat,
                'tahun' => $surat->tahun,
            ]));

            SuratRevisi::create([
                'surat_id' => $surat->id,
                'versi' => $versiBaru,
                'user_id' => $pengguna->id,
                'perubahan' => $perubahan,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $sesudah,
                'catatan' => $catatan,
            ]);

            $this->catatAudit($surat, 'revisi', $pengguna, $catatan ?: 'Isi surat terbit direvisi.', [
                'versi' => $versiBaru,
                'perubahan' => $perubahan,
            ]);

            return $surat->fresh();
        });
    }

    public function catatAudit(Surat $surat, string $aksi, ?User $pengguna = null, ?string $keterangan = null, array $data = []): SuratAuditLog
    {
        return $surat->catatAudit($aksi, $pengguna, $keterangan, $data);
    }

    public function tokenUnik(): string
    {
        do {
            $token = Str::random(48);
        } while (Surat::withTrashed()->where('token_verifikasi', $token)->exists());

        return $token;
    }

    /**
     * @return array<string, mixed>
     */
    public function dataCetak(Surat $surat, PenilaianService $penilaian, QrCodeService $qr): array
    {
        $surat->load(['mahasiswa.prodi.fakultas']);
        $mahasiswa = $surat->mahasiswa;
        $url = $surat->token_verifikasi
            ? route('surat.verifikasi', $surat->token_verifikasi)
            : null;

        return [
            'surat' => $surat,
            'mahasiswa' => $mahasiswa,
            'ipk' => $mahasiswa ? $penilaian->ipk($mahasiswa) : null,
            'sksLulus' => $mahasiswa ? $penilaian->sksLulus($mahasiswa) : 0,
            'tahunAkademik' => TahunAkademik::aktif()->first(),
            'verifikasiUrl' => $url,
            'qrDataUri' => $url ? $qr->dataUri($url) : null,
        ];
    }
}
