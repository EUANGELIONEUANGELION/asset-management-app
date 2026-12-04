<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * qr_pool — Tabel penampung QR Code yang sudah digenerate
     * namun belum terikat ke data spesifikasi aset manapun.
     *
     * Lifecycle status:
     *   'kosong'  → baru digenerate, belum ada aset yang memakai
     *   'terisi'  → sudah dipakai oleh aset (aset_id terisi)
     */
    public function up(): void
    {
        Schema::create('qr_pool', function (Blueprint $table) {
            $table->id();

            // Kode QR custom — user bebas tentukan format
            $table->string('kode_qr', 100)
                  ->unique()
                  ->comment('Kode QR custom, diketik bebas oleh user');

            // Null selama belum dipakai, terisi setelah spesifikasi diinput
            $table->unsignedBigInteger('aset_id')
                  ->nullable()
                  ->comment('FK ke aset — null jika QR belum diisi spesifikasi');

            $table->foreign('aset_id')
                  ->references('id')
                  ->on('aset')
                  ->nullOnDelete();

            // Siapa yang generate
            $table->unsignedBigInteger('generated_by')
                  ->comment('FK ke users — siapa yang generate QR ini');

            $table->foreign('generated_by')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            $table->timestamp('generated_at')->useCurrent();

            $table->enum('status', ['kosong', 'terisi'])
                  ->default('kosong')
                  ->comment('kosong = belum ada spesifikasi | terisi = sudah ada aset');

            // Catatan opsional (misal: batch label, project tertentu)
            $table->string('catatan', 255)->nullable();

            $table->timestamps();

            // Index untuk performa query listing & filter
            $table->index(['status', 'generated_by'], 'idx_qr_status_owner');
            $table->index('generated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_pool');
    }
};