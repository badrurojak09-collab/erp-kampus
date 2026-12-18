<?php

use App\Models\MasterMutu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spmi_master_acuan', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 40);
            $table->string('kode', 60);
            $table->string('nama', 150);
            $table->decimal('nilai', 8, 2)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('is_aktif')->default(true);
            $table->text('catatan')->nullable();
            $table->text('dasar_hukum')->nullable();
            $table->timestamps();

            $table->unique(['jenis', 'kode']);
            $table->index(['jenis', 'urutan']);
        });

        Schema::create('spmi_templat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('jenis', 30)->default('standar');
            $table->string('versi', 20)->nullable();
            $table->date('tanggal_berlaku')->nullable();
            $table->text('catatan_aturan')->nullable();
            $table->string('sumber', 150)->nullable();
            $table->boolean('is_bawaan')->default(false);
            $table->json('data')->nullable();
            $table->timestamps();

            $table->index(['jenis', 'is_bawaan']);
        });

        Schema::create('ami_checklist_butir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->nullable()->constrained('ami_periode')->nullOnDelete();
            $table->foreignId('standar_id')->nullable()->constrained('spmi_standar')->nullOnDelete();
            $table->foreignId('indikator_id')->nullable()->constrained('spmi_standar_indikator')->nullOnDelete();
            $table->string('kode', 30)->nullable();
            $table->text('pertanyaan');
            $table->string('jenis_jawaban', 20)->default('pilihan');
            $table->foreignId('jawaban_master_id')->nullable()->constrained('spmi_master_acuan')->nullOnDelete();
            $table->unsignedTinyInteger('skala_min')->nullable();
            $table->unsignedTinyInteger('skala_max')->nullable();
            $table->string('satuan', 30)->nullable();
            $table->decimal('bobot', 8, 2)->default(1);
            $table->boolean('wajib_bukti')->default(false);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('is_aktif')->default(true);
            $table->text('dasar_hukum')->nullable();
            $table->timestamps();

            $table->index(['periode_id', 'urutan']);
        });

        Schema::table('spmi_standar', function (Blueprint $table) {
            $table->text('dasar_hukum')->nullable();
        });

        Schema::table('spmi_standar_indikator', function (Blueprint $table) {
            $table->text('dasar_hukum')->nullable();
        });

        Schema::table('spmi_dokumen', function (Blueprint $table) {
            $table->text('dasar_hukum')->nullable();
        });

        Schema::table('ami_instrumen', function (Blueprint $table) {
            $table->text('dasar_hukum')->nullable();
            $table->string('jenis_jawaban', 20)->default('pilihan');
            $table->foreignId('checklist_butir_id')->nullable()->constrained('ami_checklist_butir')->nullOnDelete();
        });

        Schema::table('akreditasi_borang', function (Blueprint $table) {
            $table->text('dasar_hukum')->nullable();
        });

        Schema::table('akreditasi_prodi', function (Blueprint $table) {
            $table->text('dasar_hukum')->nullable();
        });

        Schema::table('akreditasi_institusi', function (Blueprint $table) {
            $table->text('dasar_hukum')->nullable();
        });

        $this->backfillMaster();
    }

    public function down(): void
    {
        Schema::table('akreditasi_institusi', function (Blueprint $table) {
            $table->dropColumn('dasar_hukum');
        });

        Schema::table('akreditasi_prodi', function (Blueprint $table) {
            $table->dropColumn('dasar_hukum');
        });

        Schema::table('akreditasi_borang', function (Blueprint $table) {
            $table->dropColumn('dasar_hukum');
        });

        Schema::table('ami_instrumen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('checklist_butir_id');
            $table->dropColumn(['dasar_hukum', 'jenis_jawaban']);
        });

        Schema::table('spmi_dokumen', function (Blueprint $table) {
            $table->dropColumn('dasar_hukum');
        });

        Schema::table('spmi_standar_indikator', function (Blueprint $table) {
            $table->dropColumn('dasar_hukum');
        });

        Schema::table('spmi_standar', function (Blueprint $table) {
            $table->dropColumn('dasar_hukum');
        });

        Schema::dropIfExists('ami_checklist_butir');
        Schema::dropIfExists('spmi_templat');
        Schema::dropIfExists('spmi_master_acuan');
    }

    private function backfillMaster(): void
    {
        $now = now();

        foreach (MasterMutu::dataAwal() as $item) {
            DB::table('spmi_master_acuan')->updateOrInsert(
                ['jenis' => $item['jenis'], 'kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'nilai' => $item['nilai'],
                    'urutan' => $item['urutan'],
                    'is_aktif' => true,
                    'catatan' => $item['catatan'],
                    'dasar_hukum' => $item['dasar_hukum'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        $peta = [
            'kelompok_standar' => ['spmi_standar', 'kategori', [
                'kemahasiswaan' => 'Kemahasiswaan', 'dosen_tendik' => 'Dosen & Tenaga Kependidikan',
                'pembelajaran' => 'Pembelajaran', 'penelitian' => 'Penelitian',
                'pengabdian' => 'Pengabdian kepada Masyarakat', 'tata_kelola' => 'Tata Kelola',
                'pengelolaan' => 'Pengelolaan', 'pembiayaan' => 'Pembiayaan', 'lainnya' => 'Lainnya',
            ]],
            'peringkat_akreditasi' => ['akreditasi_prodi', 'peringkat', []],
            'lembaga_akreditasi' => ['akreditasi_prodi', 'lembaga', []],
            'jenis_dokumen' => ['spmi_dokumen', 'jenis', [
                'kebijakan' => 'Kebijakan', 'manual' => 'Manual', 'standar' => 'Standar', 'formulir' => 'Formulir',
                'sop' => 'SOP', 'renstra' => 'Renstra', 'laporan' => 'Laporan', 'lainnya' => 'Lainnya',
            ]],
            'status_dokumen' => ['spmi_dokumen', 'status', [
                'draf' => 'Draf', 'berlaku' => 'Berlaku', 'revisi' => 'Revisi', 'kadaluarsa' => 'Kadaluarsa', 'arsip' => 'Arsip',
            ]],
            'kategori_temuan' => ['ami_temuan', 'kategori', ['mayor' => 'Mayor', 'minor' => 'Minor', 'observasi' => 'Observasi']],
            'status_temuan' => ['ami_temuan', 'status', ['terbuka' => 'Terbuka', 'dalam_perbaikan' => 'Dalam Perbaikan', 'selesai' => 'Selesai']],
            'jawaban_ami' => ['ami_instrumen', 'jawaban', [
                'sesuai' => 'Sesuai', 'sebagian' => 'Sebagian Sesuai', 'tidak_sesuai' => 'Tidak Sesuai', 'tidak_berlaku' => 'Tidak Berlaku',
            ]],
            'jenis_borang' => ['akreditasi_borang', 'jenis', ['borang' => 'Borang', 'led' => 'LED', 'dokumen' => 'Dokumen Pendukung']],
            'status_akreditasi' => ['akreditasi_prodi', 'status', ['aktif' => 'Aktif', 'riwayat' => 'Riwayat']],
        ];

        foreach ($peta as $jenis => [$tabel, $kolom, $label]) {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, $kolom)) {
                continue;
            }

            $nilaiLama = DB::table($tabel)->whereNotNull($kolom)->where($kolom, '!=', '')->distinct()->pluck($kolom);

            foreach ($nilaiLama as $nilai) {
                $nilai = (string) $nilai;

                if (DB::table('spmi_master_acuan')->where('jenis', $jenis)->where('kode', $nilai)->exists()) {
                    continue;
                }

                DB::table('spmi_master_acuan')->insert([
                    'jenis' => $jenis,
                    'kode' => $nilai,
                    'nama' => $label[$nilai] ?? $nilai,
                    'urutan' => 90,
                    'is_aktif' => true,
                    'catatan' => 'Backfill data lama',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('akreditasi_institusi')) {
            $nilaiLama = DB::table('akreditasi_institusi')->whereNotNull('peringkat')->where('peringkat', '!=', '')->distinct()->pluck('peringkat');

            foreach ($nilaiLama as $nilai) {
                DB::table('spmi_master_acuan')->updateOrInsert(
                    ['jenis' => 'peringkat_akreditasi', 'kode' => (string) $nilai],
                    ['nama' => (string) $nilai, 'urutan' => 90, 'is_aktif' => true, 'catatan' => 'Backfill data lama', 'updated_at' => $now, 'created_at' => $now],
                );
            }

            $lembaga = DB::table('akreditasi_institusi')->whereNotNull('lembaga')->where('lembaga', '!=', '')->distinct()->pluck('lembaga');

            foreach ($lembaga as $nilai) {
                DB::table('spmi_master_acuan')->updateOrInsert(
                    ['jenis' => 'lembaga_akreditasi', 'kode' => (string) $nilai],
                    ['nama' => (string) $nilai, 'urutan' => 90, 'is_aktif' => true, 'catatan' => 'Backfill data lama', 'updated_at' => $now, 'created_at' => $now],
                );
            }
        }
    }
};
