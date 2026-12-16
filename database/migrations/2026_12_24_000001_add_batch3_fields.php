<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dosen', function (Blueprint $table) {
            $table->string('email', 100)->nullable()->after('nama');
            $table->date('tanggal_lahir')->nullable()->after('email');
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->string('hari', 10)->change();
        });

        Schema::table('tahun_akademik', function (Blueprint $table) {
            $table->date('tanggal_mulai')->nullable()->after('semester');
            $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
            $table->unsignedSmallInteger('jumlah_pertemuan')->nullable()->after('tanggal_selesai');
        });

        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->unsignedSmallInteger('pertemuan_per_semester')->default(16)->after('format_nim');
            $table->unsignedSmallInteger('cuti_melahirkan_maks_hari')->default(180)->after('pertemuan_per_semester');
        });

        Schema::table('cuti', function (Blueprint $table) {
            $table->string('status', 30)->default('diajukan')->change();
            $table->string('dokumen', 255)->nullable()->after('alasan');
            $table->foreignId('direkomendasikan_oleh_id')->nullable()->after('dokumen')->constrained('users')->nullOnDelete();
            $table->timestamp('direkomendasikan_at')->nullable()->after('direkomendasikan_oleh_id');
            $table->text('catatan_rekomendasi')->nullable()->after('direkomendasikan_at');
        });
    }

    public function down(): void
    {
        Schema::table('cuti', function (Blueprint $table) {
            $table->dropConstrainedForeignId('direkomendasikan_oleh_id');
            $table->dropColumn(['dokumen', 'direkomendasikan_at', 'catatan_rekomendasi']);
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan')->change();
        });

        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->dropColumn(['pertemuan_per_semester', 'cuti_melahirkan_maks_hari']);
        });

        Schema::table('tahun_akademik', function (Blueprint $table) {
            $table->dropColumn(['tanggal_mulai', 'tanggal_selesai', 'jumlah_pertemuan']);
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->enum('hari', ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'])->change();
        });

        Schema::table('dosen', function (Blueprint $table) {
            $table->dropColumn(['email', 'tanggal_lahir']);
        });
    }
};
