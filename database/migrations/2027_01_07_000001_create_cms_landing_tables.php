<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_pengaturan', function (Blueprint $table): void {
            $table->id();
            $table->string('hero_kicker', 100)->nullable();
            $table->string('hero_judul', 200)->nullable();
            $table->text('hero_subjudul')->nullable();
            $table->string('hero_gambar', 255)->nullable();
            $table->string('hero_cta_primer_label', 60)->nullable();
            $table->string('hero_cta_primer_url', 255)->nullable();
            $table->string('hero_cta_sekunder_label', 60)->nullable();
            $table->string('hero_cta_sekunder_url', 255)->nullable();

            $table->string('sambutan_nama', 150)->nullable();
            $table->string('sambutan_jabatan', 120)->nullable();
            $table->string('sambutan_foto', 255)->nullable();
            $table->string('sambutan_kutipan', 400)->nullable();
            $table->text('sambutan_isi')->nullable();

            $table->text('footer_deskripsi')->nullable();
            $table->string('footer_copyright', 200)->nullable();
            $table->json('footer_quick_links')->nullable();

            $table->boolean('tampil_statistik')->default(true);
            $table->boolean('tampil_prodi')->default(true);
            $table->boolean('tampil_sambutan')->default(true);
            $table->boolean('tampil_fasilitas')->default(true);
            $table->boolean('tampil_berita')->default(true);
            $table->boolean('tampil_pengumuman')->default(true);
            $table->boolean('tampil_cta_pmb')->default(true);

            $table->timestamps();
        });

        Schema::create('cms_statistik', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 100);
            $table->string('nilai', 50)->nullable();
            $table->string('suffix', 20)->nullable();
            $table->string('keterangan', 160)->nullable();
            $table->string('sumber', 40)->default('manual');
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_prodi_tampil', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prodi_id')->unique()->constrained('prodi')->cascadeOnDelete();
            $table->boolean('is_tampil')->default(true);
            $table->boolean('is_unggulan')->default(false);
            $table->text('deskripsi_singkat')->nullable();
            $table->string('gambar', 255)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('cms_fasilitas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 120);
            $table->string('kategori', 60)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('gambar', 255)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_artikel', function (Blueprint $table): void {
            $table->id();
            $table->string('tipe', 20)->default('berita');
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->string('ringkasan', 400)->nullable();
            $table->longText('isi');
            $table->string('gambar', 255)->nullable();
            $table->date('tanggal_publikasi');
            $table->date('tanggal_acara')->nullable();
            $table->string('waktu_acara', 50)->nullable();
            $table->string('lokasi', 180)->nullable();
            $table->boolean('is_unggulan')->default(false);
            $table->string('status', 20)->default('draft');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tipe', 'status', 'tanggal_publikasi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_artikel');
        Schema::dropIfExists('cms_fasilitas');
        Schema::dropIfExists('cms_prodi_tampil');
        Schema::dropIfExists('cms_statistik');
        Schema::dropIfExists('cms_pengaturan');
    }
};
