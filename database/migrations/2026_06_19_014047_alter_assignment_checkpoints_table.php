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
    Schema::table('assignment_checkpoints', function (Blueprint $table) {
        if (!Schema::hasColumn('assignment_checkpoints', 'is_checked_tim')) {
            $table->boolean('is_checked_tim')->default(false)->after('is_checked');
        }
        if (!Schema::hasColumn('assignment_checkpoints', 'is_checked_svp')) {
            $table->boolean('is_checked_svp')->default(false)->after('is_checked_tim');
        }
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignment_checkpoints', function (Blueprint $table) {
            //
        });
    }
};
