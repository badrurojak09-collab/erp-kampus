<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->tambahKolom('tahun_akademik', [
            'krs_mulai_at' => fn (Blueprint $table) => $table->dateTime('krs_mulai_at')->nullable(),
            'krs_selesai_at' => fn (Blueprint $table) => $table->dateTime('krs_selesai_at')->nullable(),
            'nilai_mulai_at' => fn (Blueprint $table) => $table->dateTime('nilai_mulai_at')->nullable(),
            'nilai_selesai_at' => fn (Blueprint $table) => $table->dateTime('nilai_selesai_at')->nullable(),
            'nilai_sah_at' => fn (Blueprint $table) => $table->date('nilai_sah_at')->nullable(),
        ]);

        $kolomStatusBaru = $this->tambahKolom('kelas', [
            'status_nilai' => fn (Blueprint $table) => $table->string('status_nilai', 20)->default('draft'),
            'nilai_diajukan_at' => fn (Blueprint $table) => $table->dateTime('nilai_diajukan_at')->nullable(),
            'nilai_disahkan_at' => fn (Blueprint $table) => $table->dateTime('nilai_disahkan_at')->nullable(),
            'nilai_disahkan_oleh_id' => fn (Blueprint $table) => $table->unsignedBigInteger('nilai_disahkan_oleh_id')->nullable(),
        ]);

        if ($kolomStatusBaru && Schema::hasTable('kelas') && Schema::hasTable('nilai') && Schema::hasTable('komponen_nilai')) {
            $kelasIds = DB::table('nilai')
                ->join('komponen_nilai', 'komponen_nilai.id', '=', 'nilai.komponen_nilai_id')
                ->distinct()
                ->pluck('komponen_nilai.kelas_id');

            if ($kelasIds->isNotEmpty()) {
                DB::table('kelas')->whereIn('id', $kelasIds)->update([
                    'status_nilai' => 'disahkan',
                    'nilai_disahkan_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->tambahKolom('krs_item', [
            'memenuhi_kehadiran' => fn (Blueprint $table) => $table->boolean('memenuhi_kehadiran')->nullable(),
        ]);

        $this->tambahKolom('pengaturan_sistem', [
            'kehadiran_minimal' => fn (Blueprint $table) => $table->decimal('kehadiran_minimal', 5, 2)->default(75),
        ]);

        $this->buatTabel('riwayat_status_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('status', 20);
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->text('alasan')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->string('lampiran')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $this->tambahIndex('riwayat_status_mahasiswa', 'riwayat_status_mhs_idx', ['mahasiswa_id', 'tanggal_mulai']);

        $this->buatTabel('cuti_akademik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->string('semester', 10)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->text('alasan');
            $table->string('nomor_sk', 100)->nullable();
            $table->string('lampiran')->nullable();
            $table->string('status', 20)->default('diajukan');
            $table->foreignId('diajukan_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diproses_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diproses_at')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->dateTime('aktif_kembali_at')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('cuti_akademik', 'cuti_akademik_mhs_status_idx', ['mahasiswa_id', 'status']);
        $this->tambahIndex('cuti_akademik', 'cuti_akademik_ta_status_idx', ['tahun_akademik_id', 'status']);

        $this->buatTabel('revisi_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nilai_id')->constrained('nilai')->cascadeOnDelete();
            $table->decimal('nilai_lama', 5, 2);
            $table->decimal('nilai_baru', 5, 2);
            $table->text('alasan');
            $table->foreignId('diminta_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disetujui_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('diajukan');
            $table->text('catatan')->nullable();
            $table->dateTime('diproses_at')->nullable();
            $table->timestamps();
        });

        $this->tambahIndex('revisi_nilai', 'revisi_nilai_status_idx', ['status', 'created_at']);

        $this->buatTabel('override_proses_akademik', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('mahasiswa_id')->nullable()->constrained('mahasiswa')->nullOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('tahun_akademik_id')->nullable()->constrained('tahun_akademik')->nullOnDelete();
            $table->text('alasan');
            $table->timestamps();
        });

        $this->tambahIndex('override_proses_akademik', 'override_proses_idx', ['jenis', 'mahasiswa_id', 'tahun_akademik_id']);
    }

    public function down(): void
    {
        Schema::dropIfExists('override_proses_akademik');
        Schema::dropIfExists('revisi_nilai');
        Schema::dropIfExists('cuti_akademik');
        Schema::dropIfExists('riwayat_status_mahasiswa');

        $this->hapusKolom('pengaturan_sistem', ['kehadiran_minimal']);
        $this->hapusKolom('krs_item', ['memenuhi_kehadiran']);
        $this->hapusKolom('kelas', ['status_nilai', 'nilai_diajukan_at', 'nilai_disahkan_at', 'nilai_disahkan_oleh_id']);
        $this->hapusKolom('tahun_akademik', ['krs_mulai_at', 'krs_selesai_at', 'nilai_mulai_at', 'nilai_selesai_at', 'nilai_sah_at']);
    }

    /**
     * Tambah kolom yang belum ada. Mengembalikan true bila ada kolom baru.
     *
     * @param  array<string, callable(Blueprint): void>  $kolom
     */
    private function tambahKolom(string $tabel, array $kolom): bool
    {
        if (! Schema::hasTable($tabel)) {
            return false;
        }

        $adaBaru = false;

        foreach ($kolom as $nama => $definisi) {
            if (! Schema::hasColumn($tabel, $nama)) {
                Schema::table($tabel, function (Blueprint $table) use ($definisi) {
                    $definisi($table);
                });
                $adaBaru = true;
            }
        }

        return $adaBaru;
    }

    /**
     * @param  array<int, string>  $kolom
     */
    private function hapusKolom(string $tabel, array $kolom): void
    {
        if (! Schema::hasTable($tabel)) {
            return;
        }

        $ada = array_values(array_filter($kolom, fn (string $nama) => Schema::hasColumn($tabel, $nama)));

        if ($ada !== []) {
            Schema::table($tabel, function (Blueprint $table) use ($ada) {
                $table->dropColumn($ada);
            });
        }
    }

    private function buatTabel(string $nama, callable $definisi): void
    {
        if (! Schema::hasTable($nama)) {
            Schema::create($nama, $definisi);
        }
    }

    /**
     * Tambah index bernama pendek bila belum ada (index dengan kolom sama juga dianggap ada).
     * Aman dijalankan ulang setelah migrasi gagal di tengah jalan.
     *
     * @param  array<int, string>  $kolom
     */
    private function tambahIndex(string $tabel, string $nama, array $kolom): void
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

        Schema::table($tabel, function (Blueprint $table) use ($nama, $kolom) {
            $table->index($kolom, $nama);
        });
    }
};
