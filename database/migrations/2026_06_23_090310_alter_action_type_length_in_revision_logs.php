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
        Schema::table('assignment_revision_logs', function (Blueprint $table) {
            $table->string('action_type', 50)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignment_revision_logs', function (Blueprint $table) {
            $table->string('action_type', 255)->change(); // Mengembalikan jika di-rollback
        });
    }
};