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
    Schema::create('kpi_performance_logs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('task_id')->nullable();
        $table->unsignedBigInteger('supervisor_id');
        $table->unsignedBigInteger('user_tim_id');
        $table->integer('progress_percent');
        $table->integer('response_time_logs');
        $table->text('catatan_audit')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_performance_logs');
    }
};
