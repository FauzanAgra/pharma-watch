<?php

namespace Database\Factories;

use App\Enums\BatchStatus;
use App\Models\GoodsReceipt;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StorageLocation;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicineBatch>
 */
class MedicineBatchFactory extends Factory
{
    public function definition(): array
    {
        $qty = fake()->numberBetween(20, 120);
        $price = fake()->numberBetween(5000, 95000);

        return [
            'medicine_id' => Medicine::factory(),
            'goods_receipt_id' => GoodsReceipt::factory(),
            'supplier_id' => Supplier::factory(),
            'storage_location_id' => StorageLocation::factory(),
            'batch_number' => strtoupper(fake()->bothify('???-####?')),
            'expired_at' => now()->addMonths(fake()->numberBetween(3, 24))->toDateString(),
            'initial_qty' => $qty,
            'current_qty' => $qty,
            'unit_price' => $price,
            'subtotal_amount' => $qty * $price,
            'price_change_pct' => null,
            'status' => BatchStatus::Active,
        ];
    }
}
