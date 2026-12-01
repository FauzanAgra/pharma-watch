<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();
            $table->foreignId('goods_receipt_id')
                ->constrained('goods_receipts')
                ->restrictOnDelete();
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();
            $table->foreignId('storage_location_id')
                ->constrained('storage_locations')
                ->restrictOnDelete();
            $table->string('batch_number', 64)->index();
            $table->date('expired_at')->index();
            $table->unsignedInteger('initial_qty');
            $table->unsignedInteger('current_qty');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal_amount', 15, 2);
            $table->decimal('price_change_pct', 7, 2)->nullable();
            $table->enum('status', ['active', 'depleted', 'quarantined', 'returned', 'disposed'])
                ->default('active')
                ->index();
            $table->timestamps();

            $table->index(['medicine_id', 'status', 'expired_at', 'id'], 'idx_batches_fefo');
            $table->index(['status', 'expired_at'], 'idx_batches_expiry_status');
            $table->index(['storage_location_id', 'status'], 'idx_batches_location_status');
            $table->index(['supplier_id', 'medicine_id'], 'idx_batches_supplier_medicine');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE medicine_batches ADD CONSTRAINT chk_batches_initial_qty CHECK (initial_qty > 0)');
            DB::statement('ALTER TABLE medicine_batches ADD CONSTRAINT chk_batches_current_qty CHECK (current_qty <= initial_qty)');
            DB::statement('ALTER TABLE medicine_batches ADD CONSTRAINT chk_batches_unit_price CHECK (unit_price >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_batches');
    }
};
