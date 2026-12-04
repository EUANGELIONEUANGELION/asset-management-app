<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (!Schema::hasColumn('peminjaman', 'tanggal_mulai')) {
                $table->date('tanggal_mulai')->nullable()->after('keterangan');
            }
            if (!Schema::hasColumn('peminjaman', 'tanggal_selesai')) {
                $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
            }
            if (!Schema::hasColumn('peminjaman', 'durasi_hari')) {
                $table->integer('durasi_hari')->default(1)->after('tanggal_selesai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropColumn(['tanggal_mulai', 'tanggal_selesai', 'durasi_hari']);
        });
    }
};