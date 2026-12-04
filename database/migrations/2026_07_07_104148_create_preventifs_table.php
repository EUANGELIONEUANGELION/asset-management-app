<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('preventifs', function (Blueprint $table) {
            $table->id();
            
            // 🔗 Relasi kunci ke tabel assignments
            $table->foreignId('assignment_id')->constrained('assignments')->onDelete('cascade');
            
            // 1. Logika Request & Approval Pintu Awal
            $table->boolean('is_request_tim')->default(false);
            $table->boolean('is_approved_request')->default(true); // True jika dari SV/Admin, False jika Request Tim nunggu ACC
            
            // 2. Data Diagnosis Awal (Pop-up Ke-1)
            $table->string('kategori_error')->nullable(); // 'system_error' atau 'human_error'
            
            // 3. Data Jalur Servis (Percabangan Internal vs Vendor)
            $table->string('jalur_servis')->nullable(); // 'internal' atau 'vendor'
            $table->string('nama_vendor')->nullable();
            $table->dateTime('estimasi_selesai')->nullable();
            
            // 4. Status Kelayakan Akhir
            $table->string('status_akhir_barang')->nullable(); // 'berhasil_diperbaiki' atau 'rusak_total'
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('preventifs');
    }
};