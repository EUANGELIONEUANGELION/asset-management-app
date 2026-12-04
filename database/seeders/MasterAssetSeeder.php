<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterAssetCategory;
use App\Models\MasterSpecField;
use App\Models\MasterSpecOption;

class MasterAssetSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Notebook' => [
                ['label' => 'Tipe Processor',              'key' => 'spec_processor',      'type' => 'select', 'options' => ['Intel Core i3','Intel Core i5','Intel Core i7','AMD Ryzen 3','AMD Ryzen 5','AMD Ryzen 7']],
                ['label' => 'Kapasitas RAM',               'key' => 'spec_ram',            'type' => 'select', 'options' => ['4 GB DDR4','8 GB DDR4','16 GB DDR4','32 GB DDR4','8 GB DDR5','16 GB DDR5']],
                ['label' => 'Kapasitas Penyimpanan / SSD', 'key' => 'spec_storage',        'type' => 'select', 'options' => ['256 GB NVMe SSD','512 GB NVMe SSD','1 TB NVMe SSD']],
                ['label' => 'Model Kartu Grafis / VGA',   'key' => 'spec_vga',            'type' => 'select', 'options' => ['Intel UHD Graphics','Intel Iris Xe Graphics','AMD Radeon Graphics','NVIDIA GTX 1650','NVIDIA RTX 3050']],
                ['label' => 'Ukuran Layar',               'key' => 'spec_ukuran_layar',   'type' => 'select', 'options' => ['13.3 Inch','14.0 Inch','15.6 Inch']],
                ['label' => 'Sistem Operasi',             'key' => 'spec_sistem_operasi', 'type' => 'select', 'options' => ['Windows 10 Pro','Windows 11 Pro','Linux Ubuntu']],
                ['label' => 'Serial Number Pabrik',       'key' => 'serial_number',       'type' => 'text',   'placeholder' => 'Ketik S/N Manufaktur Pabrik...', 'required' => false],
            ],
            'Komputer' => [
                ['label' => 'Tipe Processor Desktop',        'key' => 'spec_processor',      'type' => 'select', 'options' => ['Intel Core i3','Intel Core i5','Intel Core i7','Intel Core i9','AMD Ryzen 5','AMD Ryzen 7']],
                ['label' => 'Kapasitas RAM Desktop',         'key' => 'spec_ram',            'type' => 'select', 'options' => ['8 GB','16 GB','32 GB','64 GB']],
                ['label' => 'Kapasitas Penyimpanan HDD/SSD', 'key' => 'spec_storage',        'type' => 'select', 'options' => ['512 GB SSD','1 TB SSD','512 GB SSD + 1 TB HDD','1 TB SSD + 2 TB HDD']],
                ['label' => 'Model VGA Dedicated',           'key' => 'spec_vga',            'type' => 'select', 'options' => ['Integrated Graphics','NVIDIA GTX 1660','NVIDIA RTX 3060','NVIDIA RTX 4060','AMD Radeon RX 6600']],
                ['label' => 'Kapasitas Power Supply (PSU)',  'key' => 'spec_psu',            'type' => 'select', 'options' => ['400W Standard','500W 80 Plus','550W 80 Plus Gold','650W 80 Plus Gold','750W 80 Plus Gold']],
                ['label' => 'Sistem Operasi',                'key' => 'spec_sistem_operasi', 'type' => 'select', 'options' => ['Windows 10 Pro','Windows 11 Pro','Linux Enterprise']],
                ['label' => 'Serial Number Unit',            'key' => 'serial_number',       'type' => 'text',   'placeholder' => 'S/N Casing / Motherboard...', 'required' => false],
            ],
            'Mikrotik' => [
                ['label' => 'IP Address Perangkat',       'key' => 'ip_address',       'type' => 'select', 'options' => ['192.168.1.1','192.168.88.1','10.10.10.1','Dynamic DHCP']],
                ['label' => 'Jumlah Port LAN (Ethernet)', 'key' => 'jumlah_port_lan',  'type' => 'select', 'options' => ['5 Port','8 Port','10 Port','24 Port','48 Port']],
                ['label' => 'Jumlah Port SFP / SFP+',    'key' => 'jumlah_port_sfp',  'type' => 'select', 'options' => ['None','1 Port','2 Port','4 Port']],
                ['label' => 'Versi RouterOS Default',     'key' => 'versi_routeros',   'type' => 'select', 'options' => ['RouterOS v6.x Stable','RouterOS v7.x Stable','RouterOS v7.12','RouterOS v7.15']],
                ['label' => 'Serial Number Perangkat',    'key' => 'serial_number',    'type' => 'text',   'placeholder' => 'Ketik S/N Kode Board Mikrotik...', 'required' => false],
                ['label' => 'Mac Address Port Utama',     'key' => 'mac_address',      'type' => 'text',   'placeholder' => 'Contoh: AA:BB:CC:DD:EE:FF', 'required' => false],
            ],
            'Monitor' => [
                ['label' => 'Ukuran Layar Monitor',    'key' => 'spec_ukuran_layar', 'type' => 'select', 'options' => ['19.5 Inch','21.5 Inch','23.8 Inch','27.0 Inch','32.0 Inch']],
                ['label' => 'Resolusi Layar Maksimal', 'key' => 'spec_resolusi',     'type' => 'select', 'options' => ['1366x768 HD','1920x1080 Full HD','2560x1440 2K','3840x2160 4K UltraHD']],
                ['label' => 'Refresh Rate Layar',      'key' => 'spec_refresh_rate', 'type' => 'select', 'options' => ['60 Hz','75 Hz','100 Hz','144 Hz','165 Hz']],
                ['label' => 'Jenis Panel Layar',       'key' => 'spec_jenis_panel',  'type' => 'select', 'options' => ['IPS Panel','VA Panel','TN Panel','OLED']],
                ['label' => 'Ketersediaan Port Input', 'key' => 'spec_port',         'type' => 'select', 'options' => ['1x VGA + 1x HDMI','1x HDMI + 1x DisplayPort','2x HDMI + 1x DisplayPort','Type-C Display Only']],
                ['label' => 'Serial Number Monitor',   'key' => 'serial_number',     'type' => 'text',   'placeholder' => 'S/N stiker belakang panel display...', 'required' => false],
            ],
            'Printer' => [
                ['label' => 'Jenis Printer',               'key' => 'jenis_printer',  'type' => 'select', 'options' => ['Ink Tank System','LaserJet Monokrom','LaserJet Color','Dot Matrix Office','Thermal Label Sticker']],
                ['label' => 'Warna Cetak Output',          'key' => 'warna_monokrom', 'type' => 'select', 'options' => ['Cetak Warna (Color)','Monokrom (Hitam Putih)']],
                ['label' => 'Konektivitas Interface',      'key' => 'konektivitas',   'type' => 'select', 'options' => ['USB Only','USB + Wi-Fi Wireless','USB + LAN Network','Full Interface (USB+LAN+Wi-Fi)']],
                ['label' => 'IP Address Printer Network',  'key' => 'ip_address',     'type' => 'text',   'placeholder' => 'IP Printer Statis (Kosongkan jika USB)', 'required' => false, 'optional' => true],
                ['label' => 'Serial Number Mesin Printer', 'key' => 'serial_number',  'type' => 'text',   'placeholder' => 'S/N barcode mesin printer...', 'required' => false],
            ],
            'Switch Hub' => [
                ['label' => 'Jumlah Port Switch',       'key' => 'jumlah_port',       'type' => 'select', 'options' => ['8 Port','16 Port','24 Port','48 Port']],
                ['label' => 'Kecepatan Transfer Port',  'key' => 'kecepatan_port',    'type' => 'select', 'options' => ['10/100 Mbps Fast','10/100/1000 Mbps Gigabit','10 Gbps SFP Uplink']],
                ['label' => 'Jenis Management Switch',  'key' => 'managed_unmanaged', 'type' => 'select', 'options' => ['Unmanaged (Plug and Play)','Smart Managed L2','Fully Managed L3']],
                ['label' => 'Dukungan Fitur PoE',       'key' => 'poe',               'type' => 'select', 'options' => ['Non-PoE Standard','PoE Aktif (802.3af/at)','PoE+ High Power']],
                ['label' => 'IP Address Switch Hub',    'key' => 'ip_address',        'type' => 'text',   'placeholder' => 'IP manajemen (Kosongkan jika Unmanaged)', 'required' => false, 'optional' => true],
                ['label' => 'Serial Number Switch Hub', 'key' => 'serial_number',     'type' => 'text',   'placeholder' => 'S/N stiker rackmount unit...', 'required' => false],
            ],
        ];

        foreach ($data as $namaKategori => $fields) {
            $category = MasterAssetCategory::updateOrCreate(
                ['kode' => $namaKategori],
                ['nama_tampil' => $namaKategori, 'is_active' => true]
            );

            foreach ($fields as $sort => $field) {
                $specField = MasterSpecField::updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'field_key'   => $field['key'],
                    ],
                    [
                        'label'       => $field['label'],
                        'input_type'  => $field['type'],
                        'placeholder' => $field['placeholder'] ?? null,
                        'is_required' => $field['required'] ?? ($field['type'] === 'select'),
                        'is_optional' => $field['optional'] ?? false,
                        'sort_order'  => $sort,
                    ]
                );

                // Hapus options lama lalu insert ulang agar bersih
                if ($field['type'] === 'select' && !empty($field['options'])) {
                    $specField->options()->delete();
                    foreach ($field['options'] as $i => $opt) {
                        MasterSpecOption::create([
                            'field_id'   => $specField->id,
                            'value'      => $opt,
                            'sort_order' => $i,
                        ]);
                    }
                }
            }
        }
    }
}