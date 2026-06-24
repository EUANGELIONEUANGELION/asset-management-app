<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up()
{
    Schema::table('peminjaman', function (Blueprint $table) {
        $table->string('url_foto_pengembalian')->nullable()->after('url_pdf_bast');
        $table->string('url_pdf_pengembalian')->nullable()->after('url_foto_pengembalian');
    });
}

public function down()
{
    Schema::table('peminjaman', function (Blueprint $table) {
        $table->dropColumn(['url_foto_pengembalian', 'url_pdf_pengembalian']);
    });
}
};
