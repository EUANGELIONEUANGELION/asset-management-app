<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MasterBrandSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('master_brand')->truncate();
        Schema::enableForeignKeyConstraints();

        // Daftar brand yang telah dirapikan kapitalisasinya dan di-deduplikasi
        $rawBrands = [
            'Yeastar',
            'Wearnes',
            'RouterBOARD',
            'Linksys',
            'InFocus',
            'Optoma',
            'NEC',
            'Datamax-O\'Neil',
            'Acer',
            'Fujitsu',
            'ELSA',
            'Philips',
            'Compaq',
            'Aruba',
            'AMP & VOLT',
            'Kenika',
            'Montero',
            'HSM',
            'Panasonic',
            'Kyocera',
            'ViewSonic',
            'Apple',
            'Templarius',
            'Ubiquiti',
            'MikroTik',
            'Rainer',
            'Nakajima',
            'AEC',
            '3Com',
            'BAUMA',
            'Vektor',
            'Prolink',
            'UniFi',
            'D-Link',
            'Altec Lansing',
            'Seagate',
            'Cisco',
            'Toshiba',
            'TP-Link',
            'Samsung',
            'Sony',
            'ASUS',
            'Phasor Laplace',
            'LG',
            'Rakitan',
            'Dell',
            'HP',
            'APC',
            'ICA',
            'Canon',
            'Lenovo',
            'Epson',
        ];

        // Normalisasi data unik
        $uniqueBrands = array_values(array_unique(array_map('trim', $rawBrands)));
        $now = now();
        $dataInsert = [];

        foreach ($uniqueBrands as $brand) {
            $dataInsert[] = [
                'nama_brand'  => $brand,
                'kode_brand'  => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brand), 0, 5)),
                'keterangan'  => 'Master data brand perangkat IT / Hardware',
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }

        foreach (array_chunk($dataInsert, 50) as $chunk) {
            DB::table('master_brand')->insert($chunk);
        }

        $this->command->info('Berhasil mengimpor ' . count($uniqueBrands) . ' master brand IT.');
    }
}