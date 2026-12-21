<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->buatTabel('mbkm_program', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 200);
            $table->string('jenis', 30)->default('magang');
            $table->string('mitra', 200)->nullable();
            $table->text('deskripsi')->nullable();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->string('semester', 20)->nullable();
            $table->integer('sks_akui')->default(0);
            $table->integer('kuota')->default(0);
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status', 10)->default('buka');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $this->tambahIndex('mbkm_program', 'mbkm_program_ta_status_idx', ['tahun_akademik_id', 'status']);
        $this->tambahIndex('mbkm_program', 'mbkm_program_jenis_idx', ['jenis']);

        $this->buatTabel('mbkm_pendaftar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('mbkm_program')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->date('tanggal_daftar')->nullable();
            $table->string('status', 20)->default('diajukan');
            $table->text('catatan')->nullable();
            $table->foreignId('dosen_pembimbing_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('token_verifikasi', 64)->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('mbkm_pendaftar', 'mbkm_pendaftar_unik', ['program_id', 'mahasiswa_id'], true);
        $this->tambahIndex('mbkm_pendaftar', 'mbkm_pendaftar_mhs_idx', ['mahasiswa_id', 'status']);
        $this->tambahIndex('mbkm_pendaftar', 'mbkm_pendaftar_dosen_idx', ['dosen_pembimbing_id', 'status']);
        $this->tambahIndex('mbkm_pendaftar', 'mbkm_pendaftar_token_idx', ['token_verifikasi']);

        $this->buatTabel('mbkm_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftar_id')->constrained('mbkm_pendaftar')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('judul', 255);
            $table->text('deskripsi')->nullable();
            $table->string('file_bukti')->nullable();
            $table->text('catatan_dosen')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('mbkm_aktivitas', 'mbkm_aktivitas_pendaftar_idx', ['pendaftar_id', 'tanggal']);

        $this->buatTabel('mbkm_konversi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftar_id')->constrained('mbkm_pendaftar')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->restrictOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->integer('sks')->default(0);
            $table->decimal('nilai_angka', 5, 2)->nullable();
            $table->string('nilai_huruf', 5)->nullable();
            $table->string('status', 20)->default('diajukan');
            $table->foreignId('disahkan_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disahkan_at')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('mbkm_konversi', 'mbkm_konversi_pendaftar_idx', ['pendaftar_id', 'status']);
        $this->tambahIndex('mbkm_konversi', 'mbkm_konversi_mk_idx', ['mata_kuliah_id']);

        $this->buatTabel('rpl_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->date('tanggal_pengajuan')->nullable();
            $table->string('status', 20)->default('diajukan');
            $table->text('catatan')->nullable();
            $table->foreignId('diproses_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('token_verifikasi', 64)->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('rpl_pengajuan', 'rpl_pengajuan_mhs_idx', ['mahasiswa_id', 'status']);
        $this->tambahIndex('rpl_pengajuan', 'rpl_pengajuan_token_idx', ['token_verifikasi']);

        $this->buatTabel('rpl_mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('rpl_pengajuan')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->restrictOnDelete();
            $table->integer('sks')->default(0);
            $table->decimal('nilai_angka', 5, 2)->nullable();
            $table->string('nilai_huruf', 5)->nullable();
            $table->text('dasar_usulan')->nullable();
            $table->foreignId('asesor_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('rekomendasi', 20)->nullable();
            $table->text('catatan')->nullable();
            $table->string('file_bukti')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('rpl_mata_kuliah', 'rpl_matakuliah_pengajuan_idx', ['pengajuan_id']);
        $this->tambahIndex('rpl_mata_kuliah', 'rpl_matakuliah_asesor_idx', ['asesor_id', 'rekomendasi']);

        $this->buatTabel('blok_akademik', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->cascadeOnDelete();
            $table->integer('urutan')->default(1);
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->dateTime('tanggal_krs_mulai')->nullable();
            $table->dateTime('tanggal_krs_selesai')->nullable();
            $table->date('tanggal_nilai_selesai')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('blok_akademik', 'blok_akademik_ta_urutan_idx', ['tahun_akademik_id', 'urutan']);

        if (Schema::hasTable('pengaturan_sistem') && ! Schema::hasColumn('pengaturan_sistem', 'mode_blok')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                $table->string('mode_blok', 20)->default('tidak');
            });
        }

        if (Schema::hasTable('mahasiswa') && ! Schema::hasColumn('mahasiswa', 'blok_akademik_id')) {
            Schema::table('mahasiswa', function (Blueprint $table) {
                $table->foreignId('blok_akademik_id')->nullable()->constrained('blok_akademik')->nullOnDelete();
                $table->index('blok_akademik_id', 'mahasiswa_blok_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mahasiswa') && Schema::hasColumn('mahasiswa', 'blok_akademik_id')) {
            Schema::table('mahasiswa', function (Blueprint $table) {
                $table->dropForeign(['blok_akademik_id']);
                $table->dropIndex('mahasiswa_blok_idx');
                $table->dropColumn('blok_akademik_id');
            });
        }

        if (Schema::hasTable('pengaturan_sistem') && Schema::hasColumn('pengaturan_sistem', 'mode_blok')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                $table->dropColumn('mode_blok');
            });
        }

        Schema::dropIfExists('blok_akademik');
        Schema::dropIfExists('rpl_mata_kuliah');
        Schema::dropIfExists('rpl_pengajuan');
        Schema::dropIfExists('mbkm_konversi');
        Schema::dropIfExists('mbkm_aktivitas');
        Schema::dropIfExists('mbkm_pendaftar');
        Schema::dropIfExists('mbkm_program');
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
