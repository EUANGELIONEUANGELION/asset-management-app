<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
 public function run(): void
    {
        $this->call([
            MasterAssetSeeder::class,
            MasterBrandSeeder::class,
            MasterLokasiDepartemenSeeder::class,
            MasterRuanganSeeder::class,
            UserRoleSeeder::class,
            MasterPreventiveSeeder::class,
            LegacyMatchedAssetSeeder::class, // <-- Panggil seeder ini di baris akhir
        ]);
    }
}