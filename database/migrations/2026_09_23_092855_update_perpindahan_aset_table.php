<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perpindahan_aset', function (Blueprint $table) {
            // 1. Tambah relasi ke master data baru
            $table->foreignId('master_lokasi_id')->nullable()->after('kurir_id')->constrained('master_lokasi')->nullOnDelete();
            $table->foreignId('master_departemen_id')->nullable()->after('master_lokasi_id')->constrained('master_departemen')->nullOnDelete();

            // 2. Tambah kolom referensi eDoc
            $table->string('no_edoc_referensi')->nullable()->after('master_departemen_id')->index();

            // 3. Ubah kolom foto bukti agar bersifat opsional
            $table->string('url_foto_bukti')->nullable()->change();
            $table->string('sub_departemen')->nullable()->change();

            // 4. Buang kolom BAST yang sudah tidak terpakai
            if (Schema::hasColumn('perpindahan_aset', 'url_foto_bast')) {
                $table->dropColumn('url_foto_bast');
            }
            if (Schema::hasColumn('perpindahan_aset', 'url_dokumen_bast_pdf')) {
                $table->dropColumn('url_dokumen_bast_pdf');
            }
        });
    }

    public function down(): void
    {
        Schema::table('perpindahan_aset', function (Blueprint $table) {
            $table->dropForeign(['master_lokasi_id']);
            $table->dropForeign(['master_departemen_id']);
            $table->dropColumn(['master_lokasi_id', 'master_departemen_id', 'no_edoc_referensi']);

            $table->string('url_foto_bast')->nullable();
            $table->string('url_dokumen_bast_pdf')->nullable();
        });
    }
};