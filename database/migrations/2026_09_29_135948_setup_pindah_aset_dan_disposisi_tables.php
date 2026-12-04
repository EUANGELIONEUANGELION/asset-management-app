<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Jalankan migrasi seluruh struktur pendukung Pindah Aset.
     */
    public function up(): void
    {
        // 1. Tambah kolom status_sebelum pada tabel pindah_aset
        if (Schema::hasTable('pindah_aset')) {
            Schema::table('pindah_aset', function (Blueprint $table) {
                if (!Schema::hasColumn('pindah_aset', 'status_sebelum')) {
                    $table->string('status_sebelum', 50)->nullable()->after('status')
                        ->comment('Status awal unit sebelum dipindah ke Storage TS');
                }
            });
        }

        // 2. Tambah kolom disposisi pada tabel aset
        if (Schema::hasTable('aset')) {
            Schema::table('aset', function (Blueprint $table) {
                if (!Schema::hasColumn('aset', 'disposisi')) {
                    $table->string('disposisi', 50)->default('ditahan')->after('status')
                        ->comment('Status tindak lanjut di Storage TS: ditahan, siap_distribusi, dijual, liquidated, nonaktif');
                }
            });

            // Sinkronkan data awal jika kolom is_siap_distribusi ada
            if (Schema::hasColumn('aset', 'is_siap_distribusi')) {
                DB::table('aset')
                    ->where('is_siap_distribusi', 1)
                    ->update(['disposisi' => 'siap_distribusi']);

                DB::table('aset')
                    ->where('status', 'ready')
                    ->where('is_siap_distribusi', 0)
                    ->update(['disposisi' => 'ditahan']);
            }
        }

        // 3. Buat tabel aset_disposisi (Audit trail & data tindak lanjut)
        if (!Schema::hasTable('aset_disposisi')) {
            Schema::create('aset_disposisi', function (Blueprint $table) {
                $table->id();$table->unsignedBigInteger('aset_id')->index();
                $table->unsignedBigInteger('pindah_aset_id')->nullable()->index();$table->string('disposisi_sebelum', 50)->nullable();
                $table->string('disposisi_sesudah', 50);$table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_nama', 100)->nullable();$table->text('catatan')->nullable();

                // Field dinamis tindak lanjut
                $table->date('tanggal_jual')->nullable();
                $table->string('pembeli', 255)->nullable();$table->decimal('nilai_jual', 15, 2)->nullable();

                $table->string('jenis_pelepasan', 50)->nullable(); // dibongkar_komponen, dibuang_scrap
                $table->text('komponen_diambil')->nullable();$table->unsignedBigInteger('dipasang_ke_aset_id')->nullable();

                $table->text('alasan')->nullable(); // Alasan nonaktif atau pembatalan final$table->timestamps();

                // Foreign key opsional jika tabel aset menggunakan engine InnoDB
                $table->foreign('aset_id')->references('id')->on('aset')->cascadeOnDelete();
            });
        }
    }

    /**
     * Rollback migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('aset_disposisi');

        if (Schema::hasTable('aset') && Schema::hasColumn('aset', 'disposisi')) {
            Schema::table('aset', function (Blueprint $table) {$table->dropColumn('disposisi');
            });
        }

        if (Schema::hasTable('pindah_aset') && Schema::hasColumn('pindah_aset', 'status_sebelum')) {
            Schema::table('pindah_aset', function (Blueprint $table) {$table->dropColumn('status_sebelum');
            });
        }
    }
};