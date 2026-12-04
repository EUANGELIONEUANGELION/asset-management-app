<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_servis_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->string('nama_poin')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Masukkan data default awal
        DB::table('master_servis_checkpoints')->insert([
            ['nama_poin' => 'Diagnosis Komponen & Kerusakan Fisik', 'created_at' => now()],
            ['nama_poin' => 'Pembersihan Fan & Thermal Paste Processor', 'created_at' => now()],
            ['nama_poin' => 'Pengecekan Baterai & Port Adaptor Charger', 'created_at' => now()],
            ['nama_poin' => 'Tindakan Servis / Penggantian Part', 'created_at' => now()],
            ['nama_poin' => 'Pemeriksaan Storage (SSD/HDD Health & SMART)', 'created_at' => now()],
            ['nama_poin' => 'Pengecekan RAM & Stabilitas Memori', 'created_at' => now()],
            ['nama_poin' => 'Running Test & QC Sistem', 'created_at' => now()],
            ['nama_poin' => 'QC Suhu, Keyboard, Display & Audio', 'created_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('master_servis_checkpoints');
    }
};