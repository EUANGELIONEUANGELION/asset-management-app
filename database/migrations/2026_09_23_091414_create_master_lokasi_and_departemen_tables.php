<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Master Lokasi / Kantor
        Schema::create('master_lokasi', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lokasi')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Tabel Master Departemen
        Schema::create('master_departemen', function (Blueprint $table) {
            $table->id();
            $table->string('nama_departemen')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Tabel Master Sub Departemen (Relasi ke Departemen)
        Schema::create('master_sub_departemen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departemen_id')->constrained('master_departemen')->cascadeOnDelete();
            $table->string('nama_sub_departemen');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['departemen_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_sub_departemen');
        Schema::dropIfExists('master_departemen');
        Schema::dropIfExists('master_lokasi');
    }
};