<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_log')) {
            Schema::create('audit_log', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi', 60);
                $table->string('model_type', 150);
                $table->unsignedBigInteger('model_id')->nullable();
                $table->json('data_lama')->nullable();
                $table->json('data_baru')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->nullable();
            });

            $this->tambahIndex('audit_log', 'audit_log_model_idx', ['model_type', 'model_id']);
            $this->tambahIndex('audit_log', 'audit_log_user_idx', ['user_id']);
            $this->tambahIndex('audit_log', 'audit_log_created_idx', ['created_at']);
            $this->tambahIndex('audit_log', 'audit_log_aksi_idx', ['aksi']);
        }

        Schema::table('mahasiswa', function (Blueprint $table) {
            if (! Schema::hasColumn('mahasiswa', 'nik')) {
                $table->string('nik', 32)->nullable()->after('nama');
            }
            if (! Schema::hasColumn('mahasiswa', 'nisn')) {
                $table->string('nisn', 20)->nullable()->after('nik');
            }
            if (! Schema::hasColumn('mahasiswa', 'alamat')) {
                $table->text('alamat')->nullable()->after('email');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');

        Schema::table('mahasiswa', function (Blueprint $table) {
            foreach (['nik', 'nisn', 'alamat'] as $kolom) {
                if (Schema::hasColumn('mahasiswa', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }

    /**
     * @param  array<int, string>  $kolom
     */
    private function tambahIndex(string $tabel, string $nama, array $kolom, bool $unik = false): void
    {
        $daftar = Schema::getIndexes($tabel);
        foreach ($daftar as $index) {
            if (($index['name'] ?? null) === $nama) {
                return;
            }
        }

        Schema::table($tabel, function (Blueprint $table) use ($nama, $kolom, $unik) {
            $unik ? $table->unique($kolom, $nama) : $table->index($kolom, $nama);
        });
    }
};
