<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (!Schema::hasColumn('peminjaman', 'lending_unit_id')) {
                // Tambahkan kolom sebagai unsignedBigInteger yang nullable dan ber-index
                $table->unsignedBigInteger('lending_unit_id')->nullable()->after('aset_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (Schema::hasColumn('peminjaman', 'lending_unit_id')) {
                $table->dropColumn('lending_unit_id');
            }
        });
    }
};