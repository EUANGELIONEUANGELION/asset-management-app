<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Perlebar enum: nilai lama + nilai baru
        DB::statement("ALTER TABLE dokumentasi_aset MODIFY kondisi ENUM('baru','baik','rusak_ringan','rusak_berat','aman','dengan_catatan') NULL");

        // 2. Konversi data lama
        DB::table('dokumentasi_aset')
            ->whereIn('kondisi', ['baru', 'baik'])
            ->update(['kondisi' => 'aman']);

        DB::table('dokumentasi_aset')
            ->whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])
            ->update(['kondisi' => 'dengan_catatan']);

        // 3. Persempit enum jadi 2 nilai saja
        DB::statement("ALTER TABLE dokumentasi_aset MODIFY kondisi ENUM('aman','dengan_catatan') NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE dokumentasi_aset MODIFY kondisi ENUM('baru','baik','rusak_ringan','rusak_berat','aman','dengan_catatan') NULL");

        // Pemetaan balik tidak presisi: 'aman' jadi 'baik', 'dengan_catatan' jadi 'rusak_ringan'
        DB::table('dokumentasi_aset')->where('kondisi', 'aman')->update(['kondisi' => 'baik']);
        DB::table('dokumentasi_aset')->where('kondisi', 'dengan_catatan')->update(['kondisi' => 'rusak_ringan']);

        DB::statement("ALTER TABLE dokumentasi_aset MODIFY kondisi ENUM('baru','baik','rusak_ringan','rusak_berat') NULL");
    }
};