<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Skripsi;
use App\Models\SkripsiBimbingan;
use App\Models\SkripsiPersyaratan;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SkripsiService
{
    public function __construct(
        private readonly PenilaianService $penilaian,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function ajukan(Mahasiswa $mahasiswa, User $pengguna, array $data): Skripsi
    {
        $aktif = Skripsi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereNotIn('status', ['ditolak', 'selesai'])
            ->exists();

        if ($aktif) {
            throw ValidationException::withMessages([
                'judul' => 'Masih ada pengajuan skripsi yang berjalan.',
            ]);
        }

        $tahunAkademik = TahunAkademik::findOrFail($data['tahun_akademik_id']);

        return Skripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'judul' => trim($data['judul']),
            'judul_en' => isset($data['judul_en']) && trim((string) $data['judul_en']) !== '' ? trim($data['judul_en']) : null,
            'bidang' => $data['bidang'] ?? null,
            'status' => 'diajukan',
            'tanggal_pengajuan' => now()->toDateString(),
            'created_by' => $pengguna->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function setujuiJudul(Skripsi $skripsi, User $admin, array $data): Skripsi
    {
        if ($skripsi->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'status' => 'Hanya skripsi berstatus diajukan yang dapat disetujui judulnya.',
            ]);
        }

        $pembimbing1Id = (int) $data['dosen_pembimbing1_id'];
        $penguji = array_values(array_filter([
            $data['dosen_penguji1_id'] ?? null,
            $data['dosen_penguji2_id'] ?? null,
            $data['dosen_penguji3_id'] ?? null,
        ]));

        $this->pastikanDosenBerbeda([
            $pembimbing1Id,
            $data['dosen_pembimbing2_id'] ?? null,
            ...$penguji,
        ]);

        $skripsi->update([
            'dosen_pembimbing1_id' => $pembimbing1Id,
            'dosen_pembimbing2_id' => $data['dosen_pembimbing2_id'] ?? null,
            'dosen_penguji1_id' => $data['dosen_penguji1_id'] ?? null,
            'dosen_penguji2_id' => $data['dosen_penguji2_id'] ?? null,
            'dosen_penguji3_id' => $data['dosen_penguji3_id'] ?? null,
            'tanggal_acc_judul' => now()->toDateString(),
            'catatan' => $data['catatan'] ?? $skripsi->catatan,
            'status' => 'disetujui_judul',
        ]);

        $this->buatPersyaratanBawaan($skripsi);

        return $skripsi->fresh();
    }

    public function tolakJudul(Skripsi $skripsi, string $catatan): Skripsi
    {
        if (! in_array($skripsi->status, ['diajukan', 'disetujui_judul'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Skripsi ini tidak dapat ditolak pada status '.$skripsi->label_status.'.',
            ]);
        }

        $skripsi->update([
            'status' => 'ditolak',
            'catatan' => trim($catatan),
        ]);

        return $skripsi->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function tambahBimbingan(Skripsi $skripsi, User $mahasiswa, array $data): SkripsiBimbingan
    {
        if (! in_array($skripsi->status, ['disetujui_judul', 'bimbingan', 'siap_sidang'], true)) {
            throw ValidationException::withMessages([
                'bimbingan' => 'Bimbingan hanya dapat diisi setelah judul disetujui dan sebelum sidang.',
            ]);
        }

        $daftarPembimbing = array_values(array_filter([
            $skripsi->dosen_pembimbing1_id,
            $skripsi->dosen_pembimbing2_id,
        ]));

        if ($daftarPembimbing === []) {
            throw ValidationException::withMessages([
                'bimbingan' => 'Pembimbing belum ditetapkan.',
            ]);
        }

        $dosenId = isset($data['dosen_id']) && in_array((int) $data['dosen_id'], array_map('intval', $daftarPembimbing), true)
            ? (int) $data['dosen_id']
            : (int) $daftarPembimbing[0];

        $file = $data['file_konsultasi'] ?? null;
        $unggahan = app(UnggahanService::class);
        $path = null;
        if ($file instanceof UploadedFile) {
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($file, 'skripsi', now()->year);
                $path = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
            } else {
                $path = $file->store('skripsi', 'unggahan');
            }
        }

        $bimbingan = $skripsi->bimbingan()->create([
            'dosen_id' => $dosenId,
            'tanggal' => $data['tanggal'],
            'bab_topik' => trim($data['bab_topik']),
            'catatan_mahasiswa' => $data['catatan_mahasiswa'] ?? null,
            'file_konsultasi' => $path,
            'status' => 'menunggu',
        ]);

        if ($skripsi->status === 'disetujui_judul') {
            $skripsi->update(['status' => 'bimbingan']);
        }

        return $bimbingan;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function tinjauBimbingan(SkripsiBimbingan $bimbingan, User $aktor, array $data): SkripsiBimbingan
    {
        $skripsi = $bimbingan->skripsi;
        $status = $data['status'];

        if (! in_array($status, ['disetujui', 'revisi'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status tinjauan harus disetujui atau revisi.',
            ]);
        }

        $bimbingan->update([
            'status' => $status,
            'catatan_dosen' => $data['catatan_dosen'] ?? null,
        ]);

        if ($status === 'disetujui' && $skripsi !== null) {
            $skripsi->update(['status' => 'bimbingan']);
        }

        return $bimbingan->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function jadwalkanSidang(Skripsi $skripsi, User $admin, array $data): Skripsi
    {
        if ($skripsi->dosen_pembimbing1_id === null) {
            throw ValidationException::withMessages([
                'sidang' => 'Tetapkan pembimbing lebih dulu sebelum menjadwalkan sidang.',
            ]);
        }

        if (! in_array($skripsi->status, ['bimbingan', 'siap_sidang'], true)) {
            throw ValidationException::withMessages([
                'sidang' => 'Sidang hanya dapat dijadwalkan untuk skripsi berstatus bimbingan atau siap sidang.',
            ]);
        }

        $skripsi->update([
            'tanggal_sidang' => $data['tanggal_sidang'],
            'jam_sidang' => $data['jam_sidang'],
            'ruang_sidang' => $data['ruang_sidang'],
            'status' => 'sidang',
            'token_verifikasi' => $skripsi->token_verifikasi ?? $this->tokenUnik(),
        ]);

        return $skripsi->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function inputNilai(Skripsi $skripsi, User $aktor, array $data): Skripsi
    {
        if (! in_array($skripsi->status, ['sidang', 'revisi', 'selesai'], true)) {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai hanya dapat diisi setelah sidang dijadwalkan.',
            ]);
        }

        $nilai = (float) $data['nilai_akhir'];
        $huruf = $this->penilaian->hurufMutu($nilai)?->huruf;

        $skripsi->update([
            'nilai_akhir' => $nilai,
            'nilai_huruf' => $huruf,
            'catatan' => isset($data['catatan']) && trim((string) $data['catatan']) !== ''
                ? trim($data['catatan'])
                : $skripsi->catatan,
            'status' => $skripsi->status === 'selesai' ? 'selesai' : 'revisi',
        ]);

        return $skripsi->fresh();
    }

    public function unggahRevisiFinal(Skripsi $skripsi, UploadedFile $berkas): Skripsi
    {
        if ($skripsi->status !== 'revisi') {
            throw ValidationException::withMessages([
                'revisi' => 'Unggah revisi final hanya dapat dilakukan setelah nilai sidang diisi.',
            ]);
        }

        $unggahan = app(UnggahanService::class);
        if ($unggahan->gdriveAktif()) {
            $hasil = $unggahan->simpan($berkas, 'skripsi/revisi-final', now()->year);
            $path = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
        } else {
            $path = $berkas->store('skripsi/revisi-final', 'unggahan');
        }

        $skripsi->update([
            'file_revisi_final' => $path,
            'revisi_final_at' => now(),
            'status' => 'selesai',
        ]);

        return $skripsi->fresh();
    }

    public function tambahPersyaratan(Skripsi $skripsi, string $nama, ?UploadedFile $file = null, ?User $aktor = null): SkripsiPersyaratan
    {
        $path = null;
        if ($file !== null) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($file, 'skripsi/syarat', now()->year);
                $path = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
            } else {
                $path = $file->store('skripsi/syarat', 'unggahan');
            }
        }

        return $skripsi->persyaratan()->create([
            'nama' => trim($nama),
            'terpenuhi' => false,
            'file' => $path,
            'dicentang_oleh_id' => $aktor?->id,
        ]);
    }

    public function centangPersyaratan(SkripsiPersyaratan $persyaratan, User $aktor, bool $terpenuhi): SkripsiPersyaratan
    {
        $persyaratan->update([
            'terpenuhi' => $terpenuhi,
            'dicentang_oleh_id' => $aktor->id,
            'dicentang_at' => now(),
        ]);

        return $persyaratan->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function dataBeritaAcara(Skripsi $skripsi, QrCodeService $qr): array
    {
        $skripsi->load(['mahasiswa.prodi.fakultas', 'tahunAkademik', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2', 'penguji3']);

        $url = $skripsi->token_verifikasi ? route('skripsi.verifikasi', $skripsi->token_verifikasi) : null;

        return [
            'skripsi' => $skripsi,
            'mahasiswa' => $skripsi->mahasiswa,
            'verifikasiUrl' => $url,
            'qrDataUri' => $url ? $qr->dataUri($url) : null,
        ];
    }

    public function tokenUnik(): string
    {
        do {
            $token = Str::random(48);
        } while (Skripsi::where('token_verifikasi', $token)->exists());

        return $token;
    }

    private function buatPersyaratanBawaan(Skripsi $skripsi): void
    {
        if ($skripsi->persyaratan()->exists()) {
            return;
        }

        foreach (['Kartu bimbingan', 'Naskah skripsi', 'Bebas pustaka', 'Bebas keuangan'] as $nama) {
            $skripsi->persyaratan()->create(['nama' => $nama, 'terpenuhi' => false]);
        }
    }

    /**
     * @param  array<int, int|string|null>  $daftarId
     */
    private function pastikanDosenBerbeda(array $daftarId): void
    {
        $id = array_values(array_filter(array_map('intval', $daftarId)));

        if (count($id) !== count(array_unique($id))) {
            throw ValidationException::withMessages([
                'dosen' => 'Dosen pembimbing dan penguji tidak boleh orang yang sama.',
            ]);
        }
    }
}
