<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterPreventiveSeeder extends Seeder
{
    public function run(): void
    {
        // Gunakan nama tabel sesuai yang ada di database: master_preventive_table
        DB::table('master_preventive_table')->truncate();

        $data = [
            // Task 1: Antivirus Installed
            ['task' => 'Antivirus Installed', 'deskripsi' => 'Update AV', 'urutan' => 1],
            ['task' => 'Antivirus Installed', 'deskripsi' => 'Viruses & malware', 'urutan' => 2],

            // Task 2: Clearance
            ['task' => 'Clearance', 'deskripsi' => 'Deleting Temporary Files & internet files', 'urutan' => 3],
            ['task' => 'Clearance', 'deskripsi' => 'Uninstall unused programs', 'urutan' => 4],
            ['task' => 'Clearance', 'deskripsi' => 'Empty recycle bin', 'urutan' => 5],
            ['task' => 'Clearance', 'deskripsi' => 'Registry Cleanup', 'urutan' => 6],
            ['task' => 'Clearance', 'deskripsi' => 'Run Disk Cleanup', 'urutan' => 7],
            ['task' => 'Clearance', 'deskripsi' => 'Disk Defragmenter', 'urutan' => 8],

            // Task 3: Browser/Proxy Settings
            ['task' => 'Browser/Proxy Settings', 'deskripsi' => 'Verify Proper Setting & Operation', 'urutan' => 9],

            // Task 4: Verify the following:
            ['task' => 'Verify the following:', 'deskripsi' => 'Network Setting', 'urutan' => 10],
            ['task' => 'Verify the following:', 'deskripsi' => 'TCP/IP Are Correct', 'urutan' => 11],
            ['task' => 'Verify the following:', 'deskripsi' => 'Domain Name', 'urutan' => 12],
            ['task' => 'Verify the following:', 'deskripsi' => 'Computer Name', 'urutan' => 13],

            // Task 5: Dust Removed
            ['task' => 'Dust Removed', 'deskripsi' => 'Computer Hardware / Interior Cleaning', 'urutan' => 14],
            ['task' => 'Dust Removed', 'deskripsi' => 'Casing bagian dalam & luar', 'urutan' => 15],
            ['task' => 'Dust Removed', 'deskripsi' => 'Motherboard', 'urutan' => 16],
            ['task' => 'Dust Removed', 'deskripsi' => 'Heatsink', 'urutan' => 17],
            ['task' => 'Dust Removed', 'deskripsi' => 'Fan processor', 'urutan' => 18],
            ['task' => 'Dust Removed', 'deskripsi' => 'Fan Processor berfungsi normal', 'urutan' => 19],
            ['task' => 'Dust Removed', 'deskripsi' => 'Kaki-kaki memory', 'urutan' => 20],
            ['task' => 'Dust Removed', 'deskripsi' => 'Part/komponen lengkap', 'urutan' => 21],
        ];

        foreach ($data as $item) {
            DB::table('master_preventive_table')->insert([
                'task'       => $item['task'],
                'deskripsi'  => $item['deskripsi'],
                'urutan'     => $item['urutan'],
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}