<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();
            $table->foreignId('medicine_batch_id')
                ->constrained('medicine_batches')
                ->restrictOnDelete();
            $table->enum('movement_type', ['in', 'out_fefo', 'return_out', 'quarantine_move', 'disposal_out', 'adjustment'])
                ->index();
            $table->integer('quantity_delta');
            $table->unsignedInteger('balance_before');
            $table->unsignedInteger('balance_after');
            $table->decimal('unit_price_snapshot', 15, 2);
            $table->string('reference_type', 64)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_number', 64)->nullable();
            $table->foreignId('performed_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('notes', 255)->nullable();
            $table->dateTime('occurred_at')->index();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['medicine_id', 'occurred_at'], 'idx_movements_medicine_occurred');
            $table->index(['medicine_batch_id', 'occurred_at'], 'idx_movements_batch_occurred');
            $table->index(['movement_type', 'occurred_at'], 'idx_movements_type_occurred');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
