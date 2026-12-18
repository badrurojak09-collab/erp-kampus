<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tabelFeeder = [
        'prodi',
        'mahasiswa',
        'dosen',
        'mata_kuliah',
        'tahun_akademik',
        'kelas',
        'krs',
        'krs_item',
    ];

    public function up(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->string('feeder_url', 255)->nullable()->after('tema_aksen');
            $table->string('feeder_kode_pt', 30)->nullable()->after('feeder_url');
            $table->string('feeder_username', 100)->nullable()->after('feeder_kode_pt');
            $table->text('feeder_password')->nullable()->after('feeder_username');
            $table->boolean('feeder_aktif')->default(false)->after('feeder_password');
        });

        foreach ($this->tabelFeeder as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->string('feeder_id', 100)->nullable()->after('id');
                $table->index('feeder_id');
            });
        }

        Schema::create('feeder_sinkron_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('modul', 30);
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->unsignedInteger('jumlah_sukses')->default(0);
            $table->unsignedInteger('jumlah_gagal')->default(0);
            $table->text('ringkasan')->nullable();
            $table->json('daftar_error')->nullable();
            $table->timestamps();

            $table->index(['modul', 'selesai_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feeder_sinkron_log');

        foreach ($this->tabelFeeder as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropIndex(['feeder_id']);
                $table->dropColumn('feeder_id');
            });
        }

        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->dropColumn([
                'feeder_url',
                'feeder_kode_pt',
                'feeder_username',
                'feeder_password',
                'feeder_aktif',
            ]);
        });
    }
};
