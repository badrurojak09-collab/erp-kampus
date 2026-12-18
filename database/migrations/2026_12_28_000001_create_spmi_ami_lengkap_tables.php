<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spmi_dokumen', function (Blueprint $table) {
            $table->string('kode', 50)->nullable();
            $table->string('versi', 20)->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->string('pemilik', 150)->nullable();
            $table->text('ringkasan')->nullable();
            $table->unsignedBigInteger('unit_kerja_id')->nullable();
        });

        Schema::table('akreditasi_prodi', function (Blueprint $table) {
            $table->dropUnique(['prodi_id']);
            $table->string('file_sk')->nullable();
            $table->string('status', 20)->default('aktif');
            $table->text('keterangan')->nullable();
        });

        Schema::table('akreditasi_institusi', function (Blueprint $table) {
            $table->string('file_sk')->nullable();
            $table->string('status', 20)->default('aktif');
            $table->text('keterangan')->nullable();
        });

        Schema::create('spmi_standar', function (Blueprint $table) {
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

        Schema::create('spmi_standar_indikator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_id')->constrained('spmi_standar')->cascadeOnDelete();
            $table->string('kode', 30)->nullable();
            $table->text('pernyataan');
            $table->string('target', 100)->nullable();
            $table->string('satuan', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('spmi_siklus', function (Blueprint $table) {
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

        Schema::create('spmi_ppep_item', function (Blueprint $table) {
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

        Schema::create('ami_periode', function (Blueprint $table) {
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

        Schema::create('ami_auditor', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->string('sertifikat', 150)->nullable();
            $table->boolean('is_ketua')->default(false);
            $table->timestamps();
        });

        Schema::create('ami_tugas', function (Blueprint $table) {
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

        Schema::create('ami_instrumen', function (Blueprint $table) {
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

        Schema::create('ami_temuan', function (Blueprint $table) {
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

        Schema::create('ami_tindakan_koreksi', function (Blueprint $table) {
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

        Schema::create('ami_temuan_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('temuan_id')->constrained('ami_temuan')->cascadeOnDelete();
            $table->foreignId('tindakan_koreksi_id')->nullable()->constrained('ami_tindakan_koreksi')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 50);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('rtm', function (Blueprint $table) {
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

        Schema::create('rtm_tindak_lanjut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rtm_id')->constrained('rtm')->cascadeOnDelete();
            $table->text('uraian');
            $table->string('penanggung_jawab', 150)->nullable();
            $table->date('tenggat')->nullable();
            $table->string('status', 20)->default('belum');
            $table->timestamps();
        });

        Schema::create('akreditasi_borang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('nama', 150);
            $table->string('jenis', 30)->default('borang');
            $table->string('file')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index('prodi_id');
        });

        Schema::create('akreditasi_butir', function (Blueprint $table) {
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

        Schema::table('akreditasi_institusi', function (Blueprint $table) {
            $table->dropColumn(['file_sk', 'status', 'keterangan']);
        });

        Schema::table('akreditasi_prodi', function (Blueprint $table) {
            $table->dropColumn(['file_sk', 'status', 'keterangan']);
            $table->unique('prodi_id');
        });

        Schema::table('spmi_dokumen', function (Blueprint $table) {
            $table->dropColumn(['kode', 'versi', 'tanggal_terbit', 'pemilik', 'ringkasan', 'unit_kerja_id']);
        });
    }
};
