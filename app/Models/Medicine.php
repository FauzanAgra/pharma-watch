<?php

namespace App\Models;

use App\Enums\StorageZone;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property string|null $generic_name
 * @property string $category
 * @property string $dosage_form
 * @property string $base_unit
 * @property int $min_stock_threshold
 * @property StorageZone $storage_requirement
 * @property int|null $default_location_id
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'sku',
    'name',
    'generic_name',
    'category',
    'dosage_form',
    'base_unit',
    'min_stock_threshold',
    'storage_requirement',
    'default_location_id',
    'is_active',
])]
class Medicine extends Model
{
    /** @use HasFactory<MedicineFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'min_stock_threshold' => 'integer',
            'storage_requirement' => StorageZone::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<StorageLocation, $this>
     */
    public function defaultLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class, 'default_location_id');
    }

    /**
     * @return HasMany<MedicineBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
