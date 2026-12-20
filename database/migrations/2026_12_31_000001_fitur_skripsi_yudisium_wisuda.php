<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->buatTabel('skripsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->string('judul', 500);
            $table->string('judul_en', 500)->nullable();
            $table->string('bidang', 150)->nullable();
            $table->foreignId('dosen_pembimbing1_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('dosen_pembimbing2_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('dosen_penguji1_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('dosen_penguji2_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('dosen_penguji3_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('status', 25)->default('diajukan');
            $table->date('tanggal_pengajuan')->nullable();
            $table->date('tanggal_acc_judul')->nullable();
            $table->date('tanggal_sidang')->nullable();
            $table->string('jam_sidang', 10)->nullable();
            $table->string('ruang_sidang', 150)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('nilai_huruf', 5)->nullable();
            $table->text('catatan')->nullable();
            $table->string('file_revisi_final')->nullable();
            $table->dateTime('revisi_final_at')->nullable();
            $table->string('token_verifikasi', 64)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $this->tambahIndex('skripsi', 'skripsi_mhs_status_idx', ['mahasiswa_id', 'status']);
        $this->tambahIndex('skripsi', 'skripsi_ta_status_idx', ['tahun_akademik_id', 'status']);
        $this->tambahIndex('skripsi', 'skripsi_token_idx', ['token_verifikasi']);
        $this->tambahIndex('skripsi', 'skripsi_sidang_idx', ['tanggal_sidang']);

        $this->buatTabel('skripsi_bimbingan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skripsi_id')->constrained('skripsi')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('dosen')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('bab_topik', 255);
            $table->text('catatan_mahasiswa')->nullable();
            $table->string('file_konsultasi')->nullable();
            $table->text('catatan_dosen')->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->timestamps();
        });

        $this->tambahIndex('skripsi_bimbingan', 'skripsi_bimbingan_skripsi_idx', ['skripsi_id', 'status']);
        $this->tambahIndex('skripsi_bimbingan', 'skripsi_bimbingan_dosen_idx', ['dosen_id', 'status']);

        $this->buatTabel('skripsi_persyaratan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skripsi_id')->constrained('skripsi')->cascadeOnDelete();
            $table->string('nama', 200);
            $table->boolean('terpenuhi')->default(false);
            $table->string('file')->nullable();
            $table->foreignId('dicentang_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('dicentang_at')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('skripsi_persyaratan', 'skripsi_persyaratan_skripsi_idx', ['skripsi_id']);

        $this->buatTabel('yudisium', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->string('periode', 100);
            $table->date('tanggal_daftar')->nullable();
            $table->date('tanggal_yudisium')->nullable();
            $table->string('status', 25)->default('diajukan');
            $table->decimal('ipk', 4, 2)->nullable();
            $table->integer('total_sks')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('diproses_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nomor_ijazah', 100)->nullable();
            $table->date('tanggal_ijazah')->nullable();
            $table->string('gelar', 100)->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->string('file_syarat')->nullable();
            $table->string('token_verifikasi', 64)->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('yudisium', 'yudisium_mhs_status_idx', ['mahasiswa_id', 'status']);
        $this->tambahIndex('yudisium', 'yudisium_ta_status_idx', ['tahun_akademik_id', 'status']);
        $this->tambahIndex('yudisium', 'yudisium_token_idx', ['token_verifikasi']);

        $this->buatTabel('wisuda', function (Blueprint $table) {
            $table->id();
            $table->integer('tahun_wisuda');
            $table->date('tanggal_wisuda')->nullable();
            $table->string('lokasi', 200)->nullable();
            $table->integer('kuota')->default(0);
            $table->decimal('biaya', 12, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('wisuda', 'wisuda_tahun_idx', ['tahun_wisuda']);

        $this->buatTabel('wisuda_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wisuda_id')->constrained('wisuda')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->date('tanggal_daftar')->nullable();
            $table->string('status', 20)->default('terdaftar');
            $table->integer('jumlah_tamu')->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('wisuda_peserta', 'wisuda_peserta_unik', ['wisuda_id', 'mahasiswa_id'], true);
        $this->tambahIndex('wisuda_peserta', 'wisuda_peserta_status_idx', ['wisuda_id', 'status']);
    }

    public function down(): void
    {
        Schema::dropIfExists('wisuda_peserta');
        Schema::dropIfExists('wisuda');
        Schema::dropIfExists('yudisium');
        Schema::dropIfExists('skripsi_persyaratan');
        Schema::dropIfExists('skripsi_bimbingan');
        Schema::dropIfExists('skripsi');
    }

    private function buatTabel(string $nama, callable $definisi): void
    {
        if (! Schema::hasTable($nama)) {
            Schema::create($nama, $definisi);
        }
    }

    /**
     * @param  array<int, string>  $kolom
     */
    private function tambahIndex(string $tabel, string $nama, array $kolom, bool $unik = false): void
    {
        if (! Schema::hasTable($tabel)) {
            return;
        }

        foreach (Schema::getIndexes($tabel) as $index) {
            if (($index['name'] ?? null) === $nama) {
                return;
            }

            if (($index['columns'] ?? []) === $kolom) {
                return;
            }
        }

        Schema::table($tabel, function (Blueprint $table) use ($nama, $kolom, $unik) {
            $unik ? $table->unique($kolom, $nama) : $table->index($kolom, $nama);
        });
    }
};
