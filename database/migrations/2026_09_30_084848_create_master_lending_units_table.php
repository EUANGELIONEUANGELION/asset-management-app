<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_lending_units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aset_id')->nullable()->index()->comment('Relasi opsional ke pool aset utama');
            $table->enum('kategori_perangkat', ['laptop', 'pc'])->default('laptop')->index();
            $table->string('hostname', 100)->unique();
            $table->string('no_aset', 100)->nullable()->index();
            $table->string('no_sap', 100)->nullable();
            $table->string('rfid_code', 100)->nullable()->index();
            $table->string('serial_number', 100)->nullable();
            $table->string('nomor_garansi', 100)->nullable();
            $table->string('brand', 100);
            $table->string('tipe', 100);
            
            // Spesifikasi Hardware Dinamis (Sesuai AssetAssignmentController)
            $table->string('processor', 100)->nullable();
            $table->string('ram', 50)->nullable();
            $table->string('storage', 100)->nullable();
            $table->string('vga', 100)->nullable();
            $table->string('os', 100)->nullable();
            $table->string('psu', 100)->nullable();
            $table->string('ukuran_layar', 50)->nullable();
            $table->string('tahun_pengadaan', 10)->nullable();
            
            // Administrasi
            $table->unsignedBigInteger('pt_pemilik_id')->nullable();
            $table->string('pt_pemilik_nama', 150)->nullable();
            $table->string('kondisi', 50)->default('baik');
            $table->string('status', 50)->default('ready')->comment('ready, dipinjamkan, maintenance, nonaktif');
            $table->string('url_foto', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('aset_id')->references('id')->on('aset')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_lending_units');
    }
};