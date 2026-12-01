<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disposal_records', function (Blueprint $table) {
            $table->id();
            $table->string('disposal_number', 40)->unique();
            $table->foreignId('medicine_batch_id')->constrained('medicine_batches')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('loss_value', 15, 2);
            $table->enum('status', ['quarantined', 'disposed'])->default('quarantined')->index();
            $table->string('disposal_method', 120)->nullable();
            $table->string('witness_name', 120)->nullable();
            $table->string('witness_role', 80)->nullable();
            $table->string('evidence_photo_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('quarantined_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('quarantined_at');
            $table->dateTime('disposed_at')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE disposal_records ADD CONSTRAINT chk_disposal_records_qty CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('disposal_records');
    }
};
