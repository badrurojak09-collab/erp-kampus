<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('peminjaman')) {
            Schema::table('peminjaman', function (Blueprint $table) {
                if (! Schema::hasColumn('peminjaman', 'eksemplar_id')) {
                    $table->unsignedBigInteger('eksemplar_id')->nullable()->after('buku_id');
                }
                if (! Schema::hasColumn('peminjaman', 'jumlah_perpanjangan')) {
                    $table->unsignedSmallInteger('jumlah_perpanjangan')->default(0)->after('jatuh_tempo');
                }
                if (! Schema::hasColumn('peminjaman', 'tanggal_perpanjangan_terakhir')) {
                    $table->date('tanggal_perpanjangan_terakhir')->nullable()->after('jumlah_perpanjangan');
                }
                if (! Schema::hasColumn('peminjaman', 'denda_dibayar')) {
                    $table->decimal('denda_dibayar', 12, 2)->default(0)->after('denda');
                }
                if (! Schema::hasColumn('peminjaman', 'denda_dibebaskan')) {
                    $table->boolean('denda_dibebaskan')->default(false)->after('denda_dibayar');
                }
                if (! Schema::hasColumn('peminjaman', 'alasan_pembebasan_denda')) {
                    $table->string('alasan_pembebasan_denda', 255)->nullable()->after('denda_dibebaskan');
                }
                if (! Schema::hasColumn('peminjaman', 'denda_dibebaskan_oleh_id')) {
                    $table->unsignedBigInteger('denda_dibebaskan_oleh_id')->nullable()->after('alasan_pembebasan_denda');
                }
                if (! Schema::hasColumn('peminjaman', 'denda_dibebaskan_pada')) {
                    $table->timestamp('denda_dibebaskan_pada')->nullable()->after('denda_dibebaskan_oleh_id');
                }
                if (! Schema::hasColumn('peminjaman', 'kondisi_kembali')) {
                    $table->string('kondisi_kembali', 20)->default('baik')->after('status');
                }
                if (! Schema::hasColumn('peminjaman', 'catatan')) {
                    $table->string('catatan', 255)->nullable()->after('kondisi_kembali');
                }
                if (! Schema::hasColumn('peminjaman', 'diperpanjang_oleh_id')) {
                    $table->unsignedBigInteger('diperpanjang_oleh_id')->nullable()->after('diproses_oleh_id');
                }
                if (! Schema::hasColumn('peminjaman', 'dikembalikan_oleh_id')) {
                    $table->unsignedBigInteger('dikembalikan_oleh_id')->nullable()->after('diperpanjang_oleh_id');
                }
            });

            if (! $this->indexExists('peminjaman', 'pinjam_eks_id_idx')) {
                Schema::table('peminjaman', function (Blueprint $table) {
                    $table->index('eksemplar_id', 'pinjam_eks_id_idx');
                });
            }
            if (! $this->indexExists('peminjaman', 'pinjam_status_jt_idx')) {
                Schema::table('peminjaman', function (Blueprint $table) {
                    $table->index(['status', 'jatuh_tempo'], 'pinjam_status_jt_idx');
                });
            }
            if (! $this->indexExists('peminjaman', 'pinjam_agt_status_idx')) {
                Schema::table('peminjaman', function (Blueprint $table) {
                    $table->index(['anggota_id', 'status'], 'pinjam_agt_status_idx');
                });
            }
        }

        if (Schema::hasTable('anggota_perpustakaan')) {
            Schema::table('anggota_perpustakaan', function (Blueprint $table) {
                if (! Schema::hasColumn('anggota_perpustakaan', 'diblokir_otomatis')) {
                    $table->boolean('diblokir_otomatis')->default(false);
                }
                if (! Schema::hasColumn('anggota_perpustakaan', 'alasan_blokir')) {
                    $table->string('alasan_blokir', 255)->nullable();
                }
                if (! Schema::hasColumn('anggota_perpustakaan', 'diblokir_pada')) {
                    $table->timestamp('diblokir_pada')->nullable();
                }
            });
        }

        if (! Schema::hasTable('reservasi_perpustakaan')) {
            Schema::create('reservasi_perpustakaan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('buku_id');
                $table->unsignedBigInteger('anggota_id');
                $table->string('status', 20)->default('menunggu');
                $table->timestamp('tanggal_reservasi')->nullable();
                $table->timestamp('tersedia_pada')->nullable();
                $table->timestamp('batas_ambil')->nullable();
                $table->timestamp('diambil_pada')->nullable();
                $table->timestamp('dibatalkan_pada')->nullable();
                $table->unsignedBigInteger('peminjaman_id')->nullable();
                $table->unsignedBigInteger('eksemplar_id')->nullable();
                $table->string('catatan', 255)->nullable();
                $table->unsignedBigInteger('diproses_oleh_id')->nullable();
                $table->timestamps();

                $table->index(['buku_id', 'status', 'id'], 'rsv_buku_status_id_idx');
                $table->index(['anggota_id', 'status'], 'rsv_agt_status_idx');
                $table->index('status', 'rsv_status_idx');
            });
        }

        if (! Schema::hasTable('pembayaran_denda_perpustakaan')) {
            Schema::create('pembayaran_denda_perpustakaan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('peminjaman_id');
                $table->unsignedBigInteger('anggota_id');
                $table->decimal('jumlah', 12, 2);
                $table->string('metode', 30)->default('tunai');
                $table->date('tanggal_bayar');
                $table->string('catatan', 255)->nullable();
                $table->unsignedBigInteger('diterima_oleh_id')->nullable();
                $table->timestamps();

                $table->index('peminjaman_id', 'bayar_denda_pinjam_idx');
                $table->index('anggota_id', 'bayar_denda_agt_idx');
                $table->index('tanggal_bayar', 'bayar_denda_tgl_idx');
            });
        }

        if (! Schema::hasTable('notifikasi_perpustakaan')) {
            Schema::create('notifikasi_perpustakaan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('anggota_id');
                $table->string('jenis', 40)->default('info');
                $table->string('judul', 150);
                $table->text('pesan');
                $table->string('tautan', 255)->nullable();
                $table->timestamp('dibaca_pada')->nullable();
                $table->string('referensi_tipe', 60)->nullable();
                $table->unsignedBigInteger('referensi_id')->nullable();
                $table->timestamps();

                $table->index(['anggota_id', 'dibaca_pada'], 'notif_perpus_agt_baca_idx');
                $table->index('jenis', 'notif_perpus_jenis_idx');
            });
        }

        if (Schema::hasTable('pengaturan_perpustakaan')) {
            Schema::table('pengaturan_perpustakaan', function (Blueprint $table) {
                if (! Schema::hasColumn('pengaturan_perpustakaan', 'maks_perpanjangan')) {
                    $table->unsignedSmallInteger('maks_perpanjangan')->default(2);
                }
                if (! Schema::hasColumn('pengaturan_perpustakaan', 'denda_maksimal')) {
                    $table->decimal('denda_maksimal', 12, 2)->default(50000);
                }
                if (! Schema::hasColumn('pengaturan_perpustakaan', 'blokir_denda_melebihi')) {
                    $table->decimal('blokir_denda_melebihi', 12, 2)->default(50000);
                }
                if (! Schema::hasColumn('pengaturan_perpustakaan', 'blokir_terlambat_hari')) {
                    $table->unsignedSmallInteger('blokir_terlambat_hari')->default(14);
                }
            });
        }

        if (Schema::hasTable('pengaturan_sistem')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                if (! Schema::hasColumn('pengaturan_sistem', 'lama_pinjam_default')) {
                    $table->unsignedSmallInteger('lama_pinjam_default')->nullable()->default(7);
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'maks_eksemplar_per_anggota')) {
                    $table->unsignedSmallInteger('maks_eksemplar_per_anggota')->nullable()->default(3);
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'maks_perpanjangan_perpustakaan')) {
                    $table->unsignedSmallInteger('maks_perpanjangan_perpustakaan')->nullable()->default(2);
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'denda_maksimal_perpustakaan')) {
                    $table->decimal('denda_maksimal_perpustakaan', 12, 2)->nullable()->default(50000);
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'blokir_denda_melebihi')) {
                    $table->decimal('blokir_denda_melebihi', 12, 2)->nullable()->default(50000);
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'blokir_terlambat_hari')) {
                    $table->unsignedSmallInteger('blokir_terlambat_hari')->nullable()->default(14);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengaturan_sistem')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                foreach ([
                    'lama_pinjam_default',
                    'maks_eksemplar_per_anggota',
                    'maks_perpanjangan_perpustakaan',
                    'denda_maksimal_perpustakaan',
                    'blokir_denda_melebihi',
                    'blokir_terlambat_hari',
                ] as $kolom) {
                    if (Schema::hasColumn('pengaturan_sistem', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        if (Schema::hasTable('pengaturan_perpustakaan')) {
            Schema::table('pengaturan_perpustakaan', function (Blueprint $table) {
                foreach ([
                    'maks_perpanjangan',
                    'denda_maksimal',
                    'blokir_denda_melebihi',
                    'blokir_terlambat_hari',
                ] as $kolom) {
                    if (Schema::hasColumn('pengaturan_perpustakaan', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        Schema::dropIfExists('notifikasi_perpustakaan');
        Schema::dropIfExists('pembayaran_denda_perpustakaan');
        Schema::dropIfExists('reservasi_perpustakaan');

        if (Schema::hasTable('anggota_perpustakaan')) {
            Schema::table('anggota_perpustakaan', function (Blueprint $table) {
                foreach (['diblokir_otomatis', 'alasan_blokir', 'diblokir_pada'] as $kolom) {
                    if (Schema::hasColumn('anggota_perpustakaan', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        if (Schema::hasTable('peminjaman')) {
            foreach (['pinjam_eks_id_idx', 'pinjam_status_jt_idx', 'pinjam_agt_status_idx'] as $idx) {
                if ($this->indexExists('peminjaman', $idx)) {
                    Schema::table('peminjaman', function (Blueprint $table) use ($idx) {
                        $table->dropIndex($idx);
                    });
                }
            }

            Schema::table('peminjaman', function (Blueprint $table) {
                foreach ([
                    'eksemplar_id',
                    'jumlah_perpanjangan',
                    'tanggal_perpanjangan_terakhir',
                    'denda_dibayar',
                    'denda_dibebaskan',
                    'alasan_pembebasan_denda',
                    'denda_dibebaskan_oleh_id',
                    'denda_dibebaskan_pada',
                    'kondisi_kembali',
                    'catatan',
                    'diperpanjang_oleh_id',
                    'dikembalikan_oleh_id',
                ] as $kolom) {
                    if (Schema::hasColumn('peminjaman', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }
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
