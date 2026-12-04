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
        // Site menentukan nama proses: factory = Pengembalian, graha = Pemindahan.
        // Nullable agar data lama aman (tampil sebagai "Pemindahan" tanpa label site).
        Schema::table($this->tabel(), function (Blueprint $table) {
            if (!Schema::hasColumn($this->tabel(), 'site')) {
                $table->string('site', 20)->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table($this->tabel(), function (Blueprint $table) {
            if (Schema::hasColumn($this->tabel(), 'site')) {
                $table->dropIndex(['site']);
                $table->dropColumn('site');
            }
        });
    }
};