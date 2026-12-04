<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AssetMigrationRollbackSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->warn("Memulai proses rollback data hasil AssetMigrationSeeder...");

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        try {
            // 1. Kosongkan tabel relasi operasional
            $this->command->info("Mengosongkan tabel perpindahan_aset...");
            DB::table('perpindahan_aset')->truncate();

            $this->command->info("Mengosongkan tabel assignments...");
            DB::table('assignments')->truncate();

            // 2. Kosongkan tabel detail atribut & spesifikasi
            $this->command->info("Mengosongkan tabel asset_attributes...");
            DB::table('asset_attributes')->truncate();

            // 3. Reset atau kosongkan QR pool
            $this->command->info("Mengosongkan tabel qr_pool...");
            DB::table('qr_pool')->truncate();

            // 4. Kosongkan tabel utama aset
            $this->command->info("Mengosongkan tabel aset...");
            DB::table('aset')->truncate();

            // 5. Kosongkan riwayat log preventif (jika ada data testing preventif sebelumnya)
            if (\Illuminate\Support\Facades\Schema::hasTable('preventif_record_items')) {
                DB::table('preventif_record_items')->truncate();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('preventif_records')) {
                DB::table('preventif_records')->truncate();
            }

            $this->command->info("ROLLBACK BERHASIL! Seluruh data aset dan distribusinya telah bersih.");
        } catch (\Exception $e) {
            $this->command->error("Gagal melakukan rollback: " . $e->getMessage());
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }
    }
}