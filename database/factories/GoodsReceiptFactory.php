<?php

namespace Database\Factories;

use App\Enums\InputMethod;
use App\Models\GoodsReceipt;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoodsReceipt>
 */
class GoodsReceiptFactory extends Factory
{
    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-3 months', 'now');

        return [
            'receipt_number' => 'GR-'.now()->format('Ym').'-'.strtoupper(fake()->unique()->bothify('####')),
            'invoice_number' => 'INV-'.strtoupper(fake()->unique()->bothify('??-######')),
            'supplier_id' => Supplier::factory(),
            'received_by' => User::factory(),
            'received_at' => $date,
            'invoice_date' => $date->format('Y-m-d'),
            'total_amount' => 0,
            'input_method' => InputMethod::Manual,
            'invoice_image_path' => null,
            'ocr_metadata' => null,
            'notes' => null,
        ];
    }
}
