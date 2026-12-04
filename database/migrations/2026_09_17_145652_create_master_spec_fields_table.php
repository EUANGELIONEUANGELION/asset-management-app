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
 Schema::create('master_spec_fields', function (Blueprint $table) {
    $table->id();
    $table->foreignId('category_id')->constrained('master_asset_categories')->cascadeOnDelete();
    $table->string('field_key', 100);           // 'spec_processor', 'ip_address', dll
    $table->string('label', 150);
    $table->enum('input_type', ['select', 'text'])->default('select');
    $table->string('placeholder', 200)->nullable();
    $table->boolean('is_required')->default(true);
    $table->boolean('is_optional')->default(false);
    $table->integer('sort_order')->default(0);
    $table->timestamps();

    $table->unique(['category_id', 'field_key']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_spec_fields');
    }
};
