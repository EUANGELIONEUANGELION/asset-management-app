<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pindah_aset', function (Blueprint $table) {
            if (!Schema::hasColumn('pindah_aset', 'status_sebelum')) {
                $table->string('status_sebelum', 50)->nullable()->after('status')
                      ->comment('Status unit aset sebelum dipindah ke Storage TS');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pindah_aset', function (Blueprint $table) {
            if (Schema::hasColumn('pindah_aset', 'status_sebelum')) {
                $table->dropColumn('status_sebelum');
            }
        });
    }
};