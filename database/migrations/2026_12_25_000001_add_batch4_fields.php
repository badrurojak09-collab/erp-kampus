<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->text('google_drive_kredensial')->nullable()->after('foto');
            $table->string('google_drive_shared_drive_id', 100)->nullable()->after('google_drive_kredensial');
        });

        Schema::table('surat', function (Blueprint $table) {
            $table->string('nomor_surat', 100)->nullable()->change();
        });

        Schema::table('surat', function (Blueprint $table) {
            $table->string('sumber', 20)->default('admin')->after('jenis');
            $table->foreignId('mahasiswa_id')->nullable()->after('user_id')->constrained('mahasiswa')->nullOnDelete();
            $table->string('jenis_surat', 50)->nullable()->after('mahasiswa_id');
            $table->string('pengajuan_status', 20)->nullable()->after('jenis_surat');
            $table->text('catatan_verifikasi')->nullable()->after('pengajuan_status');
            $table->foreignId('diverifikasi_oleh_id')->nullable()->after('catatan_verifikasi')->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable()->after('diverifikasi_oleh_id');
            $table->string('token_verifikasi', 100)->nullable()->unique()->after('diverifikasi_at');
            $table->unsignedInteger('versi')->default(1)->after('token_verifikasi');
            $table->timestamp('diterbitkan_at')->nullable()->after('versi');
            $table->string('dokumen_pendukung', 255)->nullable()->after('file_scan');
            $table->string('penyimpanan', 20)->nullable()->after('dokumen_pendukung');
            $table->string('file_scan_penyimpanan', 20)->nullable()->after('penyimpanan');
            $table->string('file_scan_drive_id', 150)->nullable()->after('file_scan_penyimpanan');
            $table->string('file_scan_drive_url', 500)->nullable()->after('file_scan_drive_id');
            $table->string('dokumen_pendukung_penyimpanan', 20)->nullable()->after('file_scan_drive_url');
            $table->string('dokumen_pendukung_drive_id', 150)->nullable()->after('dokumen_pendukung_penyimpanan');
            $table->string('dokumen_pendukung_drive_url', 500)->nullable()->after('dokumen_pendukung_drive_id');
        });

        Schema::table('spmi_dokumen', function (Blueprint $table) {
            $table->string('file', 255)->nullable()->after('keterangan');
            $table->string('penyimpanan', 20)->nullable()->after('file');
            $table->string('drive_file_id', 150)->nullable()->after('penyimpanan');
            $table->string('drive_url', 500)->nullable()->after('drive_file_id');
        });

        Schema::create('surat_revisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_id')->constrained('surat')->cascadeOnDelete();
            $table->unsignedInteger('versi');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('perubahan')->nullable();
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['surat_id', 'versi']);
        });

        Schema::create('surat_audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_id')->nullable()->constrained('surat')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 50);
            $table->text('keterangan')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();

            $table->index(['surat_id', 'aksi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_audit_log');
        Schema::dropIfExists('surat_revisi');

        Schema::table('spmi_dokumen', function (Blueprint $table) {
            $table->dropColumn(['file', 'penyimpanan', 'drive_file_id', 'drive_url']);
        });

        Schema::table('surat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mahasiswa_id');
            $table->dropConstrainedForeignId('diverifikasi_oleh_id');
            $table->dropColumn([
                'sumber',
                'jenis_surat',
                'pengajuan_status',
                'catatan_verifikasi',
                'diverifikasi_at',
                'token_verifikasi',
                'versi',
                'diterbitkan_at',
                'dokumen_pendukung',
                'penyimpanan',
                'file_scan_penyimpanan',
                'file_scan_drive_id',
                'file_scan_drive_url',
                'dokumen_pendukung_penyimpanan',
                'dokumen_pendukung_drive_id',
                'dokumen_pendukung_drive_url',
            ]);
        });

        Schema::table('surat', function (Blueprint $table) {
            $table->string('nomor_surat', 100)->nullable(false)->change();
        });

        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->dropColumn(['google_drive_kredensial', 'google_drive_shared_drive_id']);
        });
    }
};
