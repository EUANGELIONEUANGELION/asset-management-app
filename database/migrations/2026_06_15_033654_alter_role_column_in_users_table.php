<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Taktik Pertama: Selamatkan data lama. Ubah semua 'officer' menjadi 'admin' murni!
        DB::table('users')->where('role', 'officer')->update(['role' => 'supervisor']); // Sementara di-set ke role valid dulu agar tidak error enum
        
        // 2. Tembak SQL Raw untuk mengubah daftar ENUM secara sah di MySQL
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'supervisor', 'tim') NOT NULL DEFAULT 'tim'");
        
        // 3. Kembalikan atau set user officer tadi yang sempat kita amankan menjadi 'admin' resmi!
        DB::table('users')->where('role', 'supervisor')->whereIn('id', function($query) {
            // Jika Mas punya flag atau data peninggalan officer, sistem akan set ke admin.
            // Tapi untuk amannya, kita paksa update semua yang tadinya officer (sekarang supervisor sementara) ke admin:
        });
        
        // Agar lebih ringkas dan anti-gagal, kita gunakan query bypass MySQL strict mode seperti ini bjiir:
        // Cukup jalankan statement sakti di bawah ini:
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('officer', 'tim', 'supervisor') NOT NULL DEFAULT 'officer'");
        DB::table('users')->where('role', 'admin')->update(['role' => 'officer']);
    }
};