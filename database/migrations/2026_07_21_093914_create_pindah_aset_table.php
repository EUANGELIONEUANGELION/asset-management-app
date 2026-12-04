<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pindah_aset', function (Blueprint $table) {
            $table->id();
            $table->string('no_pindah', 50)->unique(); // Contoh: RET-20260721-001
            $table->foreignId('aset_id')->constrained('aset')->onDelete('cascade');
            $table->foreignId('supervisor_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('kurir_id')->nullable()->constrained('users')->onDelete('set null'); // User Tim/Petugas
            
            // Status & Live Progress
            $table->enum('status', [
                'belum_dikonfirmasi', 
                'sedang_dikerjakan', 
                'menunggu_validasi', 
                'selesai_acc', 
                'ditolak'
            ])->default('belum_dikonfirmasi');
            $table->integer('progress_percent')->default(10);

            // Detail Penarikan ke Storage TS
            $table->text('instruksi_supervisor')->nullable();
            $table->text('alasan_pemindahan')->nullable(); // Alasan ditarik dari divisi
            $table->string('lokasi_penyimpanan_ts')->nullable(); // Lokasi/Rak di Gudang TS
            $table->enum('kondisi_akhir', ['baru', 'baik', 'rusak_ringan', 'rusak_berat'])->nullable();
            $table->text('keterangan_lapangan')->nullable();
            $table->text('catatan_supervisor')->nullable(); // Catatan revisi jika ditolak

            // Berkas Dokumen PDF Opsional (Foto disimpan di tabel `dokumentasi_aset`)
            $table->string('url_dokumen_bast_pdf')->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pindah_aset');
    }
};