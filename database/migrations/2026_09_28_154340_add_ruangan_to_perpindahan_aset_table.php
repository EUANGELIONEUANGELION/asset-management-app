<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::table('perpindahan_aset', function (Blueprint $table) {
        if (!Schema::hasColumn('perpindahan_aset', 'master_ruangan_id')) {
            $table->unsignedBigInteger('master_ruangan_id')->nullable()->after('master_lokasi_id');
        }
        if (!Schema::hasColumn('perpindahan_aset', 'ruangan')) {
            $table->string('ruangan')->nullable()->after('sub_departemen');
        }
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('perpindahan_aset', function (Blueprint $table) {
            //
        });
    }
};
