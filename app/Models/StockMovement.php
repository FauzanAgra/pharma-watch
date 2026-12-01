<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only Stock Ledger entry.
 *
 * @property int $id
 * @property int $medicine_id
 * @property int $medicine_batch_id
 * @property MovementType $movement_type
 * @property int $quantity_delta
 * @property int $balance_before
 * @property int $balance_after
 * @property string $unit_price_snapshot
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property string|null $reference_number
 * @property int $performed_by
 * @property string|null $notes
 * @property Carbon $occurred_at
 * @property Carbon $created_at
 */
#[Fillable([
    'medicine_id',
    'medicine_batch_id',
    'movement_type',
    'quantity_delta',
    'balance_before',
    'balance_after',
    'unit_price_snapshot',
    'reference_type',
    'reference_id',
    'reference_number',
    'performed_by',
    'notes',
    'occurred_at',
])]
class StockMovement extends Model
{
    public const ?string UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'movement_type' => MovementType::class,
            'quantity_delta' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'unit_price_snapshot' => 'decimal:2',
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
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
     * @return BelongsTo<MedicineBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'medicine_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
