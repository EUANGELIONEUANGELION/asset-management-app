<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pengecekan safety gate biar tidak terjadi duplicate entry email jika seeder dijalankan ulang 
        $adminEmail = 'admin@test.com';
        
        $exists = DB::table('users')->where('email', $adminEmail)->exists();

        if (!$exists) {
            DB::table('users')->insert([
                'nama' => ' Admin ',
                'email' => $adminEmail,
                'password' => Hash::make('12345678'), 
                'no_telepon' => '081234567890',
                'role' => 'admin', // Resmi memegang tahta role admin baru hasil migrasi kita
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->command->info('🚀 SUCCESS: Akun Super Admin Wismilak berhasil disuntikkan ke database!');
            $this->command->warn('👉 Akun Login -> Email: ' . $adminEmail . ' | Password: wismilakadmin2026');
        } else {
            $this->command->comment('⚠️ NOTICE: Akun admin dengan email tersebut sudah ada di database.');
        }
    }
}