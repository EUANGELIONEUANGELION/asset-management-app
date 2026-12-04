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
     Schema::create('master_spec_options', function (Blueprint $table) {
    $table->id();
    $table->foreignId('field_id')->constrained('master_spec_fields')->cascadeOnDelete();
    $table->string('value', 150);
    $table->integer('sort_order')->default(0);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_spec_options');
    }
};
