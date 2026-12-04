<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function tabel(): string
    {
        return (new \App\Models\PindahAset)->getTable();
    }

    public function up(): void
    {
        Schema::table($this->tabel(), function (Blueprint $table) {
            // Hapus kolom kondisi_akhir karena kondisi fisik dipusatkan di dokumentasi_aset
            if (Schema::hasColumn($this->tabel(), 'kondisi_akhir')) {
                $table->dropColumn('kondisi_akhir');
            }
        });
    }

    public function down(): void
    {
        Schema::table($this->tabel(), function (Blueprint $table) {
            if (!Schema::hasColumn($this->tabel(), 'kondisi_akhir')) {
                $table->string('kondisi_akhir', 50)->nullable();
            }
        });
    }
};