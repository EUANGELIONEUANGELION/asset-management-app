<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Kolom site di tabel master lending
        Schema::table('master_lending_units', function (Blueprint $table) {$table->enum('site', ['factory', 'graha'])
                  ->nullable()
                  ->after('kategori_perangkat')
                  ->comment('Penempatan unit: factory atau graha');
        });

        // 2. Snapshot site di tabel peminjaman
        Schema::table('peminjaman', function (Blueprint $table) {$table->enum('site', ['factory', 'graha'])
                  ->nullable()
                  ->after('lending_unit_id')
                  ->comment('Snapshot site unit saat transaksi');
        });
    }

    public function down(): void
    {
        Schema::table('master_lending_units', function (Blueprint $table) {$table->dropColumn('site');
        });

        Schema::table('peminjaman', function (Blueprint $table) {$table->dropColumn('site');
        });
    }
};