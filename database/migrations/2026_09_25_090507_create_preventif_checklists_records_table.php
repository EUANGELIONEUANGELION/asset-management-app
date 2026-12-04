<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Header Riwayat Pelaksanaan Preventive
        Schema::create('preventif_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->onDelete('cascade');
            $table->string('no_dokumen')->nullable(); // Default: 2026xxxxxx
            $table->string('no_ref')->default('2100208103.C.11.01.005.F04');
            $table->string('pemakai_nama');
            $table->string('departemen');
            $table->string('lokasi_ruang');
            $table->date('tanggal_pelaksanaan');
            $table->text('catatan_kondisi')->nullable(); // Misal: performa turun, lambat, dll
            $table->foreignId('teknisi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('teknisi_nama');
            $table->timestamps();
        });

        // 2. Rincian Pilihan Checklist (OK / Repair / N/A) per Butir
        Schema::create('preventif_record_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preventif_record_id')->constrained('preventif_records')->onDelete('cascade');
            $table->string('task');
            $table->string('deskripsi');
            $table->enum('status_cek', ['ok', 'repair', 'na'])->default('ok');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preventif_record_items');
        Schema::dropIfExists('preventif_records');
    }
};
