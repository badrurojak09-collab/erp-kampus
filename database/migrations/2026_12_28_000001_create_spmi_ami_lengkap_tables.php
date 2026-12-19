<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->tambahKolom('spmi_dokumen', [
            'kode' => fn (Blueprint $table) => $table->string('kode', 50)->nullable(),
            'versi' => fn (Blueprint $table) => $table->string('versi', 20)->nullable(),
            'tanggal_terbit' => fn (Blueprint $table) => $table->date('tanggal_terbit')->nullable(),
            'pemilik' => fn (Blueprint $table) => $table->string('pemilik', 150)->nullable(),
            'ringkasan' => fn (Blueprint $table) => $table->text('ringkasan')->nullable(),
            'unit_kerja_id' => fn (Blueprint $table) => $table->unsignedBigInteger('unit_kerja_id')->nullable(),
        ]);

        $this->siapkanIndeksProdi();

        $this->tambahKolom('akreditasi_prodi', [
            'file_sk' => fn (Blueprint $table) => $table->string('file_sk')->nullable(),
            'status' => fn (Blueprint $table) => $table->string('status', 20)->default('aktif'),
            'keterangan' => fn (Blueprint $table) => $table->text('keterangan')->nullable(),
        ]);

        $this->tambahKolom('akreditasi_institusi', [
            'file_sk' => fn (Blueprint $table) => $table->string('file_sk')->nullable(),
            'status' => fn (Blueprint $table) => $table->string('status', 20)->default('aktif'),
            'keterangan' => fn (Blueprint $table) => $table->text('keterangan')->nullable(),
        ]);

        $this->buatTabel('spmi_standar', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->unsignedSmallInteger('nomor_urut')->default(0);
            $table->string('nama', 150);
            $table->string('kategori', 30)->default('lainnya');
            $table->text('pernyataan');
            $table->foreignId('penanggung_jawab_unit_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->unsignedSmallInteger('tahun_berlaku')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['kategori', 'is_aktif']);
        });

        $this->buatTabel('spmi_standar_indikator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_id')->constrained('spmi_standar')->cascadeOnDelete();
            $table->string('kode', 30)->nullable();
            $table->text('pernyataan');
            $table->string('target', 100)->nullable();
            $table->string('satuan', 50)->nullable();
            $table->timestamps();
        });

        $this->buatTabel('spmi_siklus', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->foreignId('tahun_akademik_id')->nullable()->constrained('tahun_akademik')->nullOnDelete();
            $table->string('periode', 50);
            $table->string('status', 20)->default('direncanakan');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['status', 'periode']);
        });

        $this->buatTabel('spmi_ppep_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siklus_id')->constrained('spmi_siklus')->cascadeOnDelete();
            $table->foreignId('standar_id')->constrained('spmi_standar')->restrictOnDelete();
            $table->foreignId('indikator_id')->nullable()->constrained('spmi_standar_indikator')->nullOnDelete();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->decimal('target', 15, 2)->nullable();
            $table->string('satuan', 30)->default('%');
            $table->date('jadwal_mulai')->nullable();
            $table->date('jadwal_selesai')->nullable();
            $table->decimal('realisasi', 15, 2)->nullable();
            $table->text('catatan_pelaksanaan')->nullable();
            $table->string('lampiran')->nullable();
            $table->boolean('tercapai')->nullable();
            $table->text('analisis_evaluasi')->nullable();
            $table->text('rekomendasi_evaluasi')->nullable();
            $table->text('tindakan_koreksi')->nullable();
            $table->foreignId('pengendalian_pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->date('tenggat')->nullable();
            $table->string('status_pengendalian', 20)->default('belum');
            $table->text('tindak_lanjut')->nullable();
            $table->text('verifikasi_catatan')->nullable();
            $table->foreignId('diverifikasi_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->text('rencana_peningkatan')->nullable();
            $table->timestamps();

            $table->index(['siklus_id', 'standar_id']);
        });

        $this->buatTabel('ami_periode', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->foreignId('tahun_akademik_id')->nullable()->constrained('tahun_akademik')->nullOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status', 20)->default('direncanakan');
            $table->text('lingkup')->nullable();
            $table->json('prodi_ids')->nullable();
            $table->json('unit_ids')->nullable();
            $table->json('standar_ids')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['tahun', 'status']);
        });

        $this->buatTabel('ami_auditor', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->string('sertifikat', 150)->nullable();
            $table->boolean('is_ketua')->default(false);
            $table->timestamps();
        });

        $this->buatTabel('ami_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('ami_periode')->cascadeOnDelete();
            $table->foreignId('auditor_id')->constrained('ami_auditor')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->date('tanggal');
            $table->string('ruang', 100)->nullable();
            $table->string('status', 20)->default('dijadwalkan');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['periode_id', 'tanggal']);
        });

        $this->buatTabel('ami_instrumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('ami_periode')->cascadeOnDelete();
            $table->foreignId('standar_id')->constrained('spmi_standar')->restrictOnDelete();
            $table->foreignId('indikator_id')->nullable()->constrained('spmi_standar_indikator')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->text('pertanyaan');
            $table->decimal('bobot', 6, 2)->default(1);
            $table->string('jawaban', 20)->nullable();
            $table->text('temuan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['periode_id', 'standar_id']);
        });

        $this->buatTabel('ami_temuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('ami_periode')->cascadeOnDelete();
            $table->foreignId('instrumen_id')->nullable()->constrained('ami_instrumen')->nullOnDelete();
            $table->text('uraian');
            $table->string('kategori', 20)->default('minor');
            $table->foreignId('standar_id')->nullable()->constrained('spmi_standar')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->foreignId('auditor_id')->nullable()->constrained('ami_auditor')->nullOnDelete();
            $table->date('tanggal');
            $table->string('status', 20)->default('terbuka');
            $table->timestamps();

            $table->index(['periode_id', 'status']);
        });

        $this->buatTabel('ami_tindakan_koreksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('temuan_id')->constrained('ami_temuan')->cascadeOnDelete();
            $table->text('tindakan');
            $table->string('penanggung_jawab', 150)->nullable();
            $table->date('tenggat')->nullable();
            $table->text('catatan_pelaksana')->nullable();
            $table->string('status_verifikasi', 20)->default('menunggu');
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('diverifikasi_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();
        });

        $this->buatTabel('ami_temuan_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('temuan_id')->constrained('ami_temuan')->cascadeOnDelete();
            $table->foreignId('tindakan_koreksi_id')->nullable()->constrained('ami_tindakan_koreksi')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 50);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        $this->buatTabel('rtm', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('tahun_akademik_id')->nullable()->constrained('tahun_akademik')->nullOnDelete();
            $table->text('agenda');
            $table->text('peserta')->nullable();
            $table->text('notulen')->nullable();
            $table->string('lampiran')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });

        $this->buatTabel('rtm_tindak_lanjut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rtm_id')->constrained('rtm')->cascadeOnDelete();
            $table->text('uraian');
            $table->string('penanggung_jawab', 150)->nullable();
            $table->date('tenggat')->nullable();
            $table->string('status', 20)->default('belum');
            $table->timestamps();
        });

        $this->buatTabel('akreditasi_borang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('nama', 150);
            $table->string('jenis', 30)->default('borang');
            $table->string('file')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index('prodi_id');
        });

        $this->buatTabel('akreditasi_butir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('nomor', 30)->nullable();
            $table->text('butir');
            $table->string('status', 10)->default('tidak');
            $table->string('lampiran')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('prodi_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akreditasi_butir');
        Schema::dropIfExists('akreditasi_borang');
        Schema::dropIfExists('rtm_tindak_lanjut');
        Schema::dropIfExists('rtm');
        Schema::dropIfExists('ami_temuan_riwayat');
        Schema::dropIfExists('ami_tindakan_koreksi');
        Schema::dropIfExists('ami_temuan');
        Schema::dropIfExists('ami_instrumen');
        Schema::dropIfExists('ami_tugas');
        Schema::dropIfExists('ami_auditor');
        Schema::dropIfExists('ami_periode');
        Schema::dropIfExists('spmi_ppep_item');
        Schema::dropIfExists('spmi_siklus');
        Schema::dropIfExists('spmi_standar_indikator');
        Schema::dropIfExists('spmi_standar');

        $this->hapusKolom('akreditasi_institusi', ['file_sk', 'status', 'keterangan']);

        $this->hapusKolom('akreditasi_prodi', ['file_sk', 'status', 'keterangan']);

        if (Schema::hasTable('akreditasi_prodi')) {
            $adaDuplikat = DB::table('akreditasi_prodi')
                ->select('prodi_id')
                ->groupBy('prodi_id')
                ->havingRaw('count(*) > 1')
                ->exists();

            if (! $adaDuplikat && ! $this->indeksAda('akreditasi_prodi', 'akreditasi_prodi_prodi_id_unique')) {
                Schema::table('akreditasi_prodi', function (Blueprint $table) {
                    $table->unique('prodi_id');
                });
            }

            if ($this->indeksAda('akreditasi_prodi', 'akreditasi_prodi_prodi_id_index')) {
                Schema::table('akreditasi_prodi', function (Blueprint $table) {
                    $table->dropIndex('akreditasi_prodi_prodi_id_index');
                });
            }
        }

        $this->hapusKolom('spmi_dokumen', ['kode', 'versi', 'tanggal_terbit', 'pemilik', 'ringkasan', 'unit_kerja_id']);
    }

    /**
     * Siapkan index biasa pada prodi_id agar foreign key tetap punya index
     * saat unique index dihapus (MySQL error 1553).
     */
    private function siapkanIndeksProdi(): void
    {
        if (! Schema::hasTable('akreditasi_prodi')) {
            return;
        }

        if (! $this->indeksAda('akreditasi_prodi', 'akreditasi_prodi_prodi_id_index')) {
            Schema::table('akreditasi_prodi', function (Blueprint $table) {
                $table->index('prodi_id');
            });
        }

        if ($this->indeksAda('akreditasi_prodi', 'akreditasi_prodi_prodi_id_unique')) {
            Schema::table('akreditasi_prodi', function (Blueprint $table) {
                $table->dropUnique('akreditasi_prodi_prodi_id_unique');
            });
        }
    }

    private function indeksAda(string $tabel, string $nama): bool
    {
        return in_array($nama, Schema::getIndexListing($tabel), true);
    }

    /**
     * @param  array<string, callable(Blueprint): void>  $kolom
     */
    private function tambahKolom(string $tabel, array $kolom): void
    {
        if (! Schema::hasTable($tabel)) {
            return;
        }

        foreach ($kolom as $nama => $definisi) {
            if (! Schema::hasColumn($tabel, $nama)) {
                Schema::table($tabel, function (Blueprint $table) use ($definisi) {
                    $definisi($table);
                });
            }
        }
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
};
