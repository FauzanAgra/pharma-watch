<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name', 100);
            $table->enum('zone', ['ambient', 'cold_chain', 'controlled', 'quarantine'])
                ->default('ambient')
                ->index();
            $table->string('rack_group', 32);
            $table->unsignedTinyInteger('grid_row')->default(1);
            $table->unsignedTinyInteger('grid_col')->default(1);
            $table->unsignedInteger('max_capacity_units')->default(200);
            $table->string('temperature_range', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['zone', 'grid_row', 'grid_col'], 'uq_storage_zone_grid');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE storage_locations ADD CONSTRAINT chk_storage_max_cap CHECK (max_capacity_units > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_locations');
    }
};
