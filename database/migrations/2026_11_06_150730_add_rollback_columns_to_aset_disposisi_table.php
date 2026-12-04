<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('aset_disposisi')) {
            Schema::table('aset_disposisi', function (Blueprint $table) {
                if (!Schema::hasColumn('aset_disposisi', 'status_approval')) {
                    $table->enum('status_approval', ['none', 'pending', 'approved', 'rejected'])->default('none')->after('catatan');
                }
                if (!Schema::hasColumn('aset_disposisi', 'requested_by')) {
                    $table->unsignedBigInteger('requested_by')->nullable()->after('status_approval');
                }
                if (!Schema::hasColumn('aset_disposisi', 'target_status')) {
                    $table->string('target_status', 50)->nullable()->after('requested_by');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('aset_disposisi')) {
            Schema::table('aset_disposisi', function (Blueprint $table) {
                $table->dropColumn(['status_approval', 'requested_by', 'target_status']);
            });
        }
    }
};