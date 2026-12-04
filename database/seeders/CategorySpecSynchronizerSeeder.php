<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\MasterAssetCategory;

class CategorySpecSynchronizerSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        // 1. Bersihkan tabel relasi spek dan kategori lama
        if (Schema::hasTable('master_spec_field_options')) {
            DB::table('master_spec_field_options')->truncate();
        }
        if (Schema::hasTable('master_spec_fields')) {
            DB::table('master_spec_fields')->truncate();
        }
        if (Schema::hasTable('master_asset_categories')) {
            DB::table('master_asset_categories')->truncate();
        }

        Schema::enableForeignKeyConstraints();

        // 2. Blueprint spesifikasi yang dipetakan sesuai fungsi perangkat asli
        $blueprint = [
            'Komputer' => [
                ['key' => 'spec_processor',      'label' => 'Tipe Processor Desktop',       'type' => 'text',   'required' => true],
                ['key' => 'spec_ram',            'label' => 'Kapasitas RAM Desktop',        'type' => 'text',   'required' => true],
                ['key' => 'spec_storage',        'label' => 'Kapasitas Penyimpanan HDD/SSD','type' => 'text',   'required' => true],
                ['key' => 'spec_vga',            'label' => 'Model VGA Dedicated',          'type' => 'text',   'required' => false],
                ['key' => 'spec_psu',            'label' => 'Kapasitas Power Supply (PSU)', 'type' => 'text',   'required' => false],
                ['key' => 'spec_sistem_operasi', 'label' => 'Sistem Operasi',               'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Unit',           'type' => 'text',   'required' => false],
            ],
            'Notebook' => [
                ['key' => 'spec_processor',      'label' => 'Tipe Processor Laptop',        'type' => 'text',   'required' => true],
                ['key' => 'spec_ram',            'label' => 'Kapasitas RAM Laptop',         'type' => 'text',   'required' => true],
                ['key' => 'spec_storage',        'label' => 'Kapasitas Penyimpanan / SSD',  'type' => 'text',   'required' => true],
                ['key' => 'spec_vga',            'label' => 'Model Kartu Grafis / VGA',     'type' => 'text',   'required' => false],
                ['key' => 'spec_ukuran_layar',   'label' => 'Ukuran Layar Laptop',          'type' => 'text',   'required' => false],
                ['key' => 'spec_sistem_operasi', 'label' => 'Sistem Operasi',               'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Unit',           'type' => 'text',   'required' => false],
            ],
            'Monitor' => [
                ['key' => 'spec_ukuran_layar',   'label' => 'Ukuran Layar Monitor',         'type' => 'text',   'required' => true],
                ['key' => 'spec_resolusi',       'label' => 'Resolusi Layar Maksimal',      'type' => 'text',   'required' => false],
                ['key' => 'spec_refresh_rate',   'label' => 'Refresh Rate Layar',           'type' => 'text',   'required' => false],
                ['key' => 'spec_jenis_panel',    'label' => 'Jenis Panel Layar',            'type' => 'text',   'required' => false],
                ['key' => 'spec_port',           'label' => 'Ketersediaan Port Input',      'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Monitor',        'type' => 'text',   'required' => false],
            ],
            'Printer' => [
                ['key' => 'jenis_printer',       'label' => 'Jenis Printer',                'type' => 'text',   'required' => true],
                ['key' => 'warna_monokrom',      'label' => 'Warna Cetak Output',           'type' => 'text',   'required' => false],
                ['key' => 'konektivitas',        'label' => 'Konektivitas Interface',       'type' => 'text',   'required' => false],
                ['key' => 'ip_address',          'label' => 'IP Address Printer Network',   'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Mesin Printer',  'type' => 'text',   'required' => false],
            ],
            'UPS' => [
                ['key' => 'kapasitas_daya',      'label' => 'Kapasitas Daya (VA/Watt)',     'type' => 'text',   'required' => true],
                ['key' => 'baterai',             'label' => 'Tipe / Jumlah Baterai',        'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number UPS',            'type' => 'text',   'required' => false],
            ],
            'Switch Hub' => [
                ['key' => 'jumlah_port',         'label' => 'Jumlah Port Switch',           'type' => 'text',   'required' => true],
                ['key' => 'kecepatan_port',      'label' => 'Kecepatan Transfer Port',      'type' => 'text',   'required' => false],
                ['key' => 'managed_unmanaged',   'label' => 'Jenis Management Switch',      'type' => 'select', 'required' => false, 'options' => ['Unmanaged', 'Smart Managed', 'Fully Managed L2/L3']],
                ['key' => 'poe',                 'label' => 'Dukungan Fitur PoE',           'type' => 'select', 'required' => false, 'options' => ['Non-PoE', 'PoE', 'PoE+']],
                ['key' => 'ip_address',          'label' => 'IP Address Switch Hub',        'type' => 'text',   'required' => false],
                ['key' => 'serial_number',       'label' => 'Serial Number Switch Hub',     'type' => 'text',   'required' => false],
            ]
        ];

        // 3. Masukkan kategori lalu ambil ID barunya untuk mengaitkan spec_fields
        foreach ($blueprint as $kodeKategori => $fields) {
            $kategoriId = DB::table('master_asset_categories')->insertGetId([
                'kode'         => $kodeKategori,
                'nama_tampil'  => $kodeKategori,
                'is_active'    => 1,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            foreach ($fields as $f) {
                $fieldId = DB::table('master_spec_fields')->insertGetId([
                    'category_id' => $kategoriId,
                    'field_key'   => $f['key'],
                    'label'       => $f['label'],
                    'input_type'  => $f['type'],
                    'is_required' => $f['required'] ? 1 : 0,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                if (!empty($f['options']) && Schema::hasTable('master_spec_field_options')) {
                    foreach ($f['options'] as $opt) {
                        DB::table('master_spec_field_options')->insert([
                            'spec_field_id' => $fieldId,
                            'value'         => $opt,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]);
                    }
                }
            }
        }

        $this->command->info('Sinkronisasi Master Kategori & Spesifikasi berhasil diperbaiki.');
    }
}