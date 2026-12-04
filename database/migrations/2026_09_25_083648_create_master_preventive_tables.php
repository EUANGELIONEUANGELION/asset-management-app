<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_preventive_table', function (Blueprint $table) {
            $table->id();
            $table->string('task');                 // Kategori pakem (Antivirus Installed, Clearance, Dust Removed, dll)
            $table->string('deskripsi');            // Deskripsi poin checklist (bisa diedit/ditambah)
            $table->integer('urutan')->default(1);  // Urutan tampil checklist
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_preventive_table');
    }
};