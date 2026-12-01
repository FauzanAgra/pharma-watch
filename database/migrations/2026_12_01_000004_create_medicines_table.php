<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name', 180)->index();
            $table->string('generic_name', 180)->nullable();
            $table->string('category', 80)->index();
            $table->string('dosage_form', 60);
            $table->string('base_unit', 32);
            $table->unsignedInteger('min_stock_threshold')->default(20);
            $table->enum('storage_requirement', ['ambient', 'cold_chain', 'controlled'])->default('ambient');
            $table->foreignId('default_location_id')
                ->nullable()
                ->constrained('storage_locations')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
