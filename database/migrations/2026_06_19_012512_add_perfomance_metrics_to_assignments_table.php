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
            // ✨ MENAMBAHKAN KOLOM METRIK BARU SECARA LEGAL DI DATABASE BJIIR
            if (!Schema::hasColumn('assignments', 'progress_percent')) {
                $table->integer('progress_percent')->default(0)->after('deskripsi');
            }
            if (!Schema::hasColumn('assignments', 'response_time_logs')) {
                $table->integer('response_time_logs')->nullable()->after('progress_percent');
            }
            if (!Schema::hasColumn('assignments', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('assigned_at');
            }
            if (!Schema::hasColumn('assignments', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('confirmed_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            // Drop kolom jika melakukan rollback migrasi harian
            $table->dropColumn(['progress_percent', 'response_time_logs', 'confirmed_at', 'completed_at']);
        });
    }
};