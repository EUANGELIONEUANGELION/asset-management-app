<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tambah kolom proteksi distribusi ulang pada tabel `aset`.
 *
 * Kolom baru:
 *  - is_siap_distribusi  : boolean, default FALSE.
 *                          Hanya TRUE jika Supervisor/Admin secara eksplisit mengaktifkan aset
 *                          setelah proses penarikan (pindah aset) selesai.
 *  - diaktifkan_at       : timestamp — kapan aset diaktifkan terakhir kali.
 *  - diaktifkan_oleh     : FK ke users — siapa yang mengaktifkan.
 *  - alasan_nonaktif     : text nullable — catatan supervisor saat menonaktifkan (opsional).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            // Proteksi utama — default FALSE agar aset yang baru dikembalikan
            // tidak langsung bisa didistribusikan ulang tanpa review manual.
            $table->boolean('is_siap_distribusi')
                  ->default(false)
                  ->after('status')
                  ->comment('TRUE = aset sudah diverifikasi & diaktifkan oleh Supervisor/Admin, siap redistribusi.');

            $table->timestamp('diaktifkan_at')
                  ->nullable()
                  ->after('is_siap_distribusi')
                  ->comment('Timestamp terakhir kali aset diaktifkan untuk distribusi.');

            $table->unsignedBigInteger('diaktifkan_oleh')
                  ->nullable()
                  ->after('diaktifkan_at')
                  ->comment('User ID Supervisor/Admin yang mengaktifkan.');

            $table->text('alasan_nonaktif')
                  ->nullable()
                  ->after('diaktifkan_oleh')
                  ->comment('Catatan/alasan saat Supervisor menonaktifkan aset (opsional).');

            $table->foreign('diaktifkan_oleh')
                  ->references('id')
                  ->on('users')
                  ->nullOnDelete();
        });

        // ── BACKFILL: Aset yang saat ini berstatus 'ready' dan TIDAK memiliki
        // record pindah_aset selesai_acc yang belum direset → dianggap sudah aktif.
        // Aset 'ready' hasil penarikan (direset_at NULL) → tetap FALSE, wajib diaktifkan manual.
        DB::statement("
            UPDATE aset
            SET is_siap_distribusi = TRUE
            WHERE status = 'ready'
              AND id NOT IN (
                  SELECT DISTINCT aset_id
                  FROM pindah_aset
                  WHERE status = 'selesai_acc'
                    AND direset_at IS NULL
              )
        ");
    }

    public function down(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $table->dropForeign(['diaktifkan_oleh']);
            $table->dropColumn([
                'is_siap_distribusi',
                'diaktifkan_at',
                'diaktifkan_oleh',
                'alasan_nonaktif',
            ]);
        });
    }
};