<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::table('servis_requests', function (Blueprint $table) {
        // Tambahkan kolom catatan
        if (!Schema::hasColumn('servis_requests', 'catatan_rusak_sebagian')) {
            $table->text('catatan_rusak_sebagian')->nullable()->after('status_akhir_barang');
        }
    });

    // Update tipe enum status_akhir_barang agar menerima rusak_sebagian
    DB::statement("ALTER TABLE `servis_requests` MODIFY COLUMN `status_akhir_barang` ENUM('berhasil_diperbaiki', 'rusak_sebagian', 'rusak_total') NULL");
}

public function down(): void
{
    Schema::table('servis_requests', function (Blueprint $table) {
        if (Schema::hasColumn('servis_requests', 'catatan_rusak_sebagian')) {
            $table->dropColumn('catatan_rusak_sebagian');
        }
    });

    DB::statement("ALTER TABLE `servis_requests` MODIFY COLUMN `status_akhir_barang` ENUM('berhasil_diperbaiki', 'rusak_total') NULL");
}
};
