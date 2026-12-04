<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dokumentasi_aset', function (Blueprint $table) {
            $table->string('url_foto', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('dokumentasi_aset', function (Blueprint $table) {
            $table->string('url_foto', 255)->nullable(false)->change();
        });
    }
};