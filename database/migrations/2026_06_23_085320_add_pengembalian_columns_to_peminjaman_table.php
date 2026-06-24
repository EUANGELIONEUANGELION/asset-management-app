<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) { // <-- Diubah dari 'detail_peminjaman'
            $table->string('url_foto_pengembalian')->nullable()->after('url_pdf_bast');
            $table->string('url_pdf_pengembalian')->nullable()->after('url_foto_pengembalian');
            $table->text('keterangan_pengembalian')->nullable()->after('url_pdf_pengembalian');
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) { // <-- Diubah dari 'detail_peminjaman'
            $table->dropColumn([
                'url_foto_pengembalian',
                'url_pdf_pengembalian',
                'keterangan_pengembalian'
            ]);
        });
    }
};