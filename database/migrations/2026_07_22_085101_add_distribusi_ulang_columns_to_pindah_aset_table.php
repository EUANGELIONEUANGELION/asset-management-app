<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tambah kolom siklus distribusi-ulang ke tabel pindah_aset
 *
 * Kolom ini menjadi "kunci siklus" antara DistributionController
 * dan PindahAsetController:
 *
 *   direset_at       → NULL   = pindah selesai tapi belum dibuka distribusi ulang (BLOCKER AKTIF)
 *                      filled = sudah di-unlock, aset boleh dipindah lagi
 *   direset_oleh     → user_id supervisor/admin yang menerbitkan distribusi ulang
 *   keterangan_reset → catatan audit jejak mengapa pindah lama di-unlock
 *
 * Jalankan  : php artisan migrate
 * Rollback  : php artisan migrate:rollback --step=1
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pindah_aset', function (Blueprint $table) {
            $table->timestamp('direset_at')
                  ->nullable()
                  ->after('completed_at')
                  ->comment('Diisi saat distribusi ulang diterbitkan. NULL = blocker aktif.');

            $table->unsignedBigInteger('direset_oleh')
                  ->nullable()
                  ->after('direset_at')
                  ->comment('User ID supervisor/admin yang membuka kunci siklus.');

            $table->foreign('direset_oleh')
                  ->references('id')
                  ->on('users')
                  ->nullOnDelete();

            $table->text('keterangan_reset')
                  ->nullable()
                  ->after('direset_oleh')
                  ->comment('Catatan audit distribusi ulang.');

            // Composite index untuk query guard di PindahAsetController::asetBolehDipindah()
            $table->index(
                ['aset_id', 'status', 'direset_at'],
                'idx_pindah_guard'
            );
        });
    }

    public function down(): void
    {
        Schema::table('pindah_aset', function (Blueprint $table) {
            $table->dropForeign(['direset_oleh']);
            $table->dropIndex('idx_pindah_guard');
            $table->dropColumn(['direset_at', 'direset_oleh', 'keterangan_reset']);
        });
    }
};