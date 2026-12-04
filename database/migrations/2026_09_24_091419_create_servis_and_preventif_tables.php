<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ── 1. TABEL SERVIS (Korektif / Kerusakan / Ada Tiketing Woli) ──
        Schema::create('servis_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->cascadeOnDelete();
            $table->unsignedBigInteger('assignment_id')->nullable(); // Menghubungkan ke assignment tracking alur
            
            // Data Pelapor (Bisa dari User Login atau Tamu / Publik)
            $table->string('nama_pelapor');
            $table->string('departemen_pelapor')->nullable();
            $table->string('kontak_pelapor')->nullable(); // No WA/Telp pelapor
            $table->text('keluhan'); // Detail kerusakan awal
            $table->string('no_woli')->nullable(); // Nomor tiket aplikasi Woli (Opsional)

            // Penanganan & Alur Kerja (Diagnosis + Pengerjaan dijadikan satu)
            $table->enum('jalur_servis', ['internal', 'vendor'])->default('internal');
            $table->string('nama_vendor')->nullable();
            $table->date('tanggal_tenggat')->nullable(); // Deadline penyelesaian (untuk Reminder H-1)

            // Status & Hasil Akhir
            $table->enum('status_servis', [
                'menunggu_penugasan',     // Baru diajukan publik/internal
                'dikerjakan',             // Sedang dalam perbaikan
                'menunggu_verifikasi',    // Tim sudah submit, tunggu cek Spv
                'selesai',                // Disetujui (Ready kembali)
                'rusak_total',            // Vonis rusak total (perlu pindah aset)
                'batal'                   // Dibatalkan
            ])->default('menunggu_penugasan');

            $table->enum('status_akhir_barang', ['berhasil_diperbaiki', 'rusak_total'])->nullable();
            $table->text('tindakan_perbaikan')->nullable(); // Rincian pekerjaan perbaikan
            $table->json('foto_pengerjaan')->nullable(); // Foto dokumentasi hasil servis

            $table->timestamps();
        });

        // ── 2. TABEL PREVENTIF (Pemeliharaan Berkala 5 Task Pakem) ──
        Schema::create('preventif_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->cascadeOnDelete();
            $table->unsignedBigInteger('assignment_id')->nullable();

            // Header Dokumen SOP
            $table->string('no_dokumen')->default('2100208103.C.11.01.005.F04');
            $table->string('frekuensi')->default('Yearly');
            $table->date('tanggal_pelaksanaan');
            
            // 5 Task Pakem Checklist (Disimpan dalam JSON format terstruktur)
            // 1. Antivirus Installed (Viruses & malware, Update AV)
            // 2. Clearance (Temp files, Uninstall, Recycle bin, Registry, Disk Cleanup, Defrag)
            // 3. Browser/Proxy Settings (Verify Proper Setting & Operation)
            // 4. Network Setting (TCP/IP, Domain Name, Computer Name)
            // 5. Dust Removed (Casing, Motherboard, Heatsink, Fan processor, RAM, Komponen)
            $table->json('checklist_items');

            // Catatan Kondisi & Keterangan
            $table->text('catatan_kondisi')->nullable(); // Misal: "Kondisi PC lambat aset th 2015 performa turun"
            $table->json('foto_sebelum')->nullable();
            $table->json('foto_sesudah')->nullable();

            // Status & Tanda Tangan
            $table->foreignId('teknisi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at')->nullable();
            $table->enum('status', ['draft', 'menunggu_verifikasi', 'selesai'])->default('draft');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preventif_checklists');
        Schema::dropIfExists('servis_requests');
    }
};