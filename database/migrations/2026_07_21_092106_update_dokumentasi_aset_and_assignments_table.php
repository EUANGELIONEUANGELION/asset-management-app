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
        // 1. Memastikan enum jenis_dokumentasi pada dokumentasi_aset mendukung 'bast' & 'perpindahan'
        Schema::table('dokumentasi_aset', function (Blueprint $table) {
            // Jika sebelumnya menggunakan enum standar, ubah menjadi string/enum lengkap
            $table->string('jenis_dokumentasi', 50)
                  ->default('input_aset')
                  ->change();
        });

        // 2. Memastikan kolom atribut_distribusi pada assignments siap menampung payload JSON Pindah Aset
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'atribut_distribusi')) {
                $table->longText('atribut_distribusi')->nullable()->after('response_time_logs');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dokumentasi_aset', function (Blueprint $table) {
            // Rollback jika diperlukan
        });

        Schema::table('assignments', function (Blueprint $table) {
            if (Schema::hasColumn('assignments', 'atribut_distribusi')) {
                $table->dropColumn('atribut_distribusi');
            }
        });
    }
};