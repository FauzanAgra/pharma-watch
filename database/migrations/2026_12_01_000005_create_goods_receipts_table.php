<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 40)->unique();
            $table->string('invoice_number', 80);
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();
            $table->foreignId('received_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('received_at')->index();
            $table->date('invoice_date');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->enum('input_method', ['manual', 'ai_ocr', 'demo_sample'])->default('manual');
            $table->string('invoice_image_path', 255)->nullable();
            $table->json('ocr_metadata')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['supplier_id', 'invoice_number'], 'uq_receipt_supplier_invoice');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipts');
    }
};
