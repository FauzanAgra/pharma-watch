<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Database\Factories\MedicineBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $medicine_id
 * @property int $goods_receipt_id
 * @property int $supplier_id
 * @property int $storage_location_id
 * @property string $batch_number
 * @property Carbon $expired_at
 * @property int $initial_qty
 * @property int $current_qty
 * @property string $unit_price
 * @property string $subtotal_amount
 * @property string|null $price_change_pct
 * @property BatchStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'medicine_id',
    'goods_receipt_id',
    'supplier_id',
    'storage_location_id',
    'batch_number',
    'expired_at',
    'initial_qty',
    'current_qty',
    'unit_price',
    'subtotal_amount',
    'price_change_pct',
    'status',
])]
class MedicineBatch extends Model
{
    /** @use HasFactory<MedicineBatchFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'expired_at' => 'date',
            'initial_qty' => 'integer',
            'current_qty' => 'integer',
            'unit_price' => 'decimal:2',
            'subtotal_amount' => 'decimal:2',
            'price_change_pct' => 'decimal:2',
            'status' => BatchStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * @return BelongsTo<GoodsReceipt, $this>
     */
    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<StorageLocation, $this>
     */
    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
