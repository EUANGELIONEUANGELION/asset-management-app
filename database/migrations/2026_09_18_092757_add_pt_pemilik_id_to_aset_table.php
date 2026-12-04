<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            // Tambahkan kolom jika belum ada
            if (!Schema::hasColumn('aset', 'hostname')) {
                $table->string('hostname', 100)->nullable()->after('no_sap');
            }

            if (!Schema::hasColumn('aset', 'nomor_dokumen')) {
                $table->string('nomor_dokumen', 100)->nullable()->after('nomor_garansi');
            }

            if (!Schema::hasColumn('aset', 'pt_pemilik_id')) {
                $table->foreignId('pt_pemilik_id')
                    ->nullable()
                    ->constrained('master_pt_pemilik')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            if (Schema::hasColumn('aset', 'pt_pemilik_id')) {
                $table->dropForeign(['pt_pemilik_id']);
                $table->dropColumn('pt_pemilik_id');
            }
            if (Schema::hasColumn('aset', 'nomor_dokumen')) {
                $table->dropColumn('nomor_dokumen');
            }
            if (Schema::hasColumn('aset', 'hostname')) {
                $table->dropColumn('hostname');
            }
        });
    }
};