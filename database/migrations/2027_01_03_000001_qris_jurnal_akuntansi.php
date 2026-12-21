<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengaturan_sistem')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                if (! Schema::hasColumn('pengaturan_sistem', 'qris_gambar')) {
                    $table->string('qris_gambar')->nullable();
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'qris_nama_merchant')) {
                    $table->string('qris_nama_merchant', 150)->nullable();
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'qris_nmid')) {
                    $table->string('qris_nmid', 50)->nullable();
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'qris_catatan')) {
                    $table->text('qris_catatan')->nullable();
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'qris_aktif')) {
                    $table->boolean('qris_aktif')->default(false);
                }
                if (! Schema::hasColumn('pengaturan_sistem', 'qris_batas_jam')) {
                    $table->unsignedSmallInteger('qris_batas_jam')->default(24);
                }
            });
        }

        if (Schema::hasTable('pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                if (! Schema::hasColumn('pembayaran', 'kode_unik')) {
                    $table->unsignedSmallInteger('kode_unik')->nullable();
                }
                if (! Schema::hasColumn('pembayaran', 'bukti_bayar')) {
                    $table->string('bukti_bayar')->nullable();
                }
                if (! Schema::hasColumn('pembayaran', 'qris_expired_at')) {
                    $table->dateTime('qris_expired_at')->nullable();
                }
                if (! Schema::hasColumn('pembayaran', 'nomor_qris')) {
                    $table->string('nomor_qris', 40)->nullable();
                }
                $table->enum('metode', ['transfer', 'tunai', 'va', 'e_wallet', 'qris'])->change();
            });
        }

        if (! Schema::hasTable('akun_keuangan')) {
            Schema::create('akun_keuangan', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 20)->unique();
                $table->string('nama', 120);
                $table->string('tipe', 20);
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('jurnal')) {
            Schema::create('jurnal', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal');
                $table->string('nomor', 40)->unique();
                $table->string('keterangan', 500)->nullable();
                $table->string('sumber', 30)->default('pembayaran');
                $table->string('referensi_type', 120)->nullable();
                $table->unsignedBigInteger('referensi_id')->nullable();
                $table->unsignedBigInteger('dibalik_dari_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['referensi_type', 'referensi_id'], 'jurnal_ref_idx');
                $table->index('tanggal', 'jurnal_tgl_idx');
            });
        }

        if (! Schema::hasTable('jurnal_detail')) {
            Schema::create('jurnal_detail', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('jurnal_id');
                $table->unsignedBigInteger('akun_id');
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('kredit', 15, 2)->default(0);
                $table->string('keterangan', 255)->nullable();
                $table->timestamps();

                $table->index('jurnal_id', 'jurnal_detail_jurnal_idx');
                $table->index('akun_id', 'jurnal_detail_akun_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_detail');
        Schema::dropIfExists('jurnal');
        Schema::dropIfExists('akun_keuangan');

        if (Schema::hasTable('pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                foreach (['kode_unik', 'bukti_bayar', 'qris_expired_at', 'nomor_qris'] as $kolom) {
                    if (Schema::hasColumn('pembayaran', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        if (Schema::hasTable('pengaturan_sistem')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                foreach (['qris_gambar', 'qris_nama_merchant', 'qris_nmid', 'qris_catatan', 'qris_aktif', 'qris_batas_jam'] as $kolom) {
                    if (Schema::hasColumn('pengaturan_sistem', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }
    }
};
