<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kategori_buku')) {
            Schema::create('kategori_buku', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->nullable();
                $table->string('nama', 120);
                $table->text('deskripsi')->nullable();
                $table->timestamps();

                $table->unique('kode', 'kategori_buku_kode_uniq');
            });
        }

        if (Schema::hasTable('buku')) {
            Schema::table('buku', function (Blueprint $table) {
                if (! Schema::hasColumn('buku', 'kategori_buku_id')) {
                    $table->unsignedBigInteger('kategori_buku_id')->nullable()->after('kategori');
                }
                if (! Schema::hasColumn('buku', 'edisi')) {
                    $table->string('edisi', 60)->nullable()->after('isbn');
                }
                if (! Schema::hasColumn('buku', 'bahasa')) {
                    $table->string('bahasa', 40)->nullable()->default('Indonesia')->after('edisi');
                }
                if (! Schema::hasColumn('buku', 'cover')) {
                    $table->string('cover', 255)->nullable()->after('sinopsis');
                }
                if (! Schema::hasColumn('buku', 'lokasi_rak')) {
                    $table->string('lokasi_rak', 80)->nullable()->after('cover');
                }
            });

            if (! $this->indexExists('buku', 'buku_kat_id_idx')) {
                Schema::table('buku', function (Blueprint $table) {
                    $table->index('kategori_buku_id', 'buku_kat_id_idx');
                });
            }
        }

        if (! Schema::hasTable('eksemplar_buku')) {
            Schema::create('eksemplar_buku', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('buku_id');
                $table->string('kode_inventaris', 60);
                $table->string('status', 20)->default('tersedia');
                $table->string('lokasi_rak', 80)->nullable();
                $table->string('catatan', 255)->nullable();
                $table->timestamps();

                $table->unique('kode_inventaris', 'eksemplar_kode_uniq');
                $table->index('buku_id', 'eksemplar_buku_id_idx');
                $table->index(['buku_id', 'status'], 'eksemplar_buku_status_idx');
            });
        }

        if (Schema::hasTable('anggota_perpustakaan')) {
            Schema::table('anggota_perpustakaan', function (Blueprint $table) {
                if (! Schema::hasColumn('anggota_perpustakaan', 'masa_berlaku')) {
                    $table->date('masa_berlaku')->nullable()->after('tanggal_daftar');
                }
                if (! Schema::hasColumn('anggota_perpustakaan', 'status')) {
                    $table->string('status', 20)->default('aktif')->after('aktif');
                }
                if (! Schema::hasColumn('anggota_perpustakaan', 'catatan')) {
                    $table->string('catatan', 255)->nullable()->after('masa_berlaku');
                }
            });

            if (! $this->indexExists('anggota_perpustakaan', 'agt_perpus_status_idx')) {
                Schema::table('anggota_perpustakaan', function (Blueprint $table) {
                    $table->index('status', 'agt_perpus_status_idx');
                });
            }

            if (Schema::hasColumn('anggota_perpustakaan', 'aktif') && Schema::hasColumn('anggota_perpustakaan', 'status')) {
                DB::table('anggota_perpustakaan')
                    ->where('aktif', false)
                    ->where('status', 'aktif')
                    ->update(['status' => 'nonaktif']);
            }
        }

        if (Schema::hasTable('pengaturan_sistem')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                if (! Schema::hasColumn('pengaturan_sistem', 'nama_perpustakaan')) {
                    $table->string('nama_perpustakaan', 150)->nullable();
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'nama_kepala_pustakawan')) {
                    $table->string('nama_kepala_pustakawan', 150)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengaturan_sistem')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                foreach (['nama_perpustakaan', 'nama_kepala_pustakawan'] as $kolom) {
                    if (Schema::hasColumn('pengaturan_sistem', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        if (Schema::hasTable('anggota_perpustakaan')) {
            if ($this->indexExists('anggota_perpustakaan', 'agt_perpus_status_idx')) {
                Schema::table('anggota_perpustakaan', function (Blueprint $table) {
                    $table->dropIndex('agt_perpus_status_idx');
                });
            }

            Schema::table('anggota_perpustakaan', function (Blueprint $table) {
                foreach (['masa_berlaku', 'status', 'catatan'] as $kolom) {
                    if (Schema::hasColumn('anggota_perpustakaan', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        Schema::dropIfExists('eksemplar_buku');

        if (Schema::hasTable('buku')) {
            if ($this->indexExists('buku', 'buku_kat_id_idx')) {
                Schema::table('buku', function (Blueprint $table) {
                    $table->dropIndex('buku_kat_id_idx');
                });
            }

            Schema::table('buku', function (Blueprint $table) {
                foreach (['kategori_buku_id', 'edisi', 'bahasa', 'cover', 'lokasi_rak'] as $kolom) {
                    if (Schema::hasColumn('buku', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        Schema::dropIfExists('kategori_buku');
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $indexes = DB::select("PRAGMA index_list('{$table}')");
            foreach ($indexes as $index) {
                if (($index->name ?? null) === $indexName) {
                    return true;
                }
            }

            return false;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = DB::getDatabaseName();
            $hasil = DB::select(
                'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
                [$database, $table, $indexName],
            );

            return $hasil !== [];
        }

        return false;
    }
};
