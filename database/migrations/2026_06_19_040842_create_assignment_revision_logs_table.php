<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel ini APPEND-ONLY: setiap kali submitAssetData() atau verifyApproval()
     * dijalankan, satu baris baru ditulis ke sini dan TIDAK PERNAH di-update
     * atau di-delete. Inilah yang membedakannya dari asset_attributes
     * (key 'catatan_supervisor') yang sebelumnya dipakai sebagai sumber
     * history padahal nilainya selalu di-overwrite via updateOrInsert,
     * dan kadang dihapus saat ACC — sehingga riwayat revisi sebelumnya hilang.
     */
    public function up(): void
    {
        Schema::create('assignment_revision_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_id')->nullable(); // di-null-kan saat destroyTask(), riwayat tetap tersimpan
            $table->unsignedBigInteger('aset_id')->nullable();

            // 'submit'  = tim lapangan submit/resubmit spesifikasi
            // 'acc'     = supervisor menyetujui 100%
            // 'revisi'  = supervisor menolak sebagian / reassign koreksi
            $table->enum('action_type', ['submit', 'acc', 'revisi']);

            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_nama')->nullable();

            $table->unsignedBigInteger('petugas_tim_id')->nullable(); // assigned_to pada saat kejadian
            $table->unsignedBigInteger('reassigned_to_id')->nullable(); // jika revisi dialihkan ke orang lain

            $table->unsignedTinyInteger('progress_percent')->nullable();
            $table->text('catatan')->nullable();

            // Snapshot checkpoint yang GAGAL (is_checked_svp = false) pada saat revisi ini terjadi,
            // disimpan sebagai JSON supaya tidak bergantung pada baris assignment_checkpoints
            // yang justru di-mutasi/delete sesudahnya.
            $table->json('checkpoints_snapshot')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index('assignment_id');
            $table->index(['assignment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_revision_logs');
    }
};