<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Eksekusi HANYA drop foreign key terlebih dahulu
        Schema::table('master_lending_units', function (Blueprint $table) {$table->dropForeign(['aset_id']);
        });

        // 2. Setelah constraint lepas, ubah kolom, pasang unique, dan pasang foreign key baru
        Schema::table('master_lending_units', function (Blueprint $table) {$table->unsignedBigInteger('aset_id')->nullable(false)->change();
            $table->unique('aset_id', 'unique_aset_lending');$table->foreign('aset_id')->references('id')->on('aset')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('master_lending_units', function (Blueprint $table) {
            $table->dropForeign(['aset_id']);$table->dropUnique('unique_aset_lending');
        });

        Schema::table('master_lending_units', function (Blueprint $table) {
            $table->unsignedBigInteger('aset_id')->nullable()->change();$table->foreign('aset_id')->references('id')->on('aset')->nullOnDelete();
        });
    }
};