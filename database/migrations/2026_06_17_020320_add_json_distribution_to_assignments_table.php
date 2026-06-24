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
    Schema::table('assignments', function (Blueprint $table) {
        // Kolom JSON kustom untuk menyimpan data penyerahan lapangan secara fleksibel
        $table->json('atribut_distribusi')->nullable()->after('deskripsi');
        $table->string('catatan_supervisor')->nullable()->after('status');
    });
}

public function down(): void
{
    Schema::table('assignments', function (Blueprint $table) {
        $table->dropColumn(['atribut_distribusi', 'catatan_supervisor']);
    });
}
    /**
     * Reverse the migrations.
     */
  
};
