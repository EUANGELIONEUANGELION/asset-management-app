<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            // Tambahkan kolom sub_departemen setelah departemen agar struktur rapi
            $table->string('sub_departemen')->nullable()->after('departemen');
            // Pastikan juga kolom keterangan tersedia jika Anda menggunakannya
            $table->text('keterangan')->nullable()->after('url_pdf_bast');
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropColumn(['sub_departemen', 'keterangan']);
        });
    }
};