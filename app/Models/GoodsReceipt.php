<?php

namespace App\Models;

use App\Enums\InputMethod;
use Database\Factories\GoodsReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $receipt_number
 * @property string $invoice_number
 * @property int $supplier_id
 * @property int $received_by
 * @property Carbon $received_at
 * @property Carbon $invoice_date
 * @property string $total_amount
 * @property InputMethod $input_method
 * @property string|null $invoice_image_path
 * @property array<string, mixed>|null $ocr_metadata
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'receipt_number',
    'invoice_number',
    'supplier_id',
    'received_by',
    'received_at',
    'invoice_date',
    'total_amount',
    'input_method',
    'invoice_image_path',
    'ocr_metadata',
    'notes',
])]
class GoodsReceipt extends Model
{
    /** @use HasFactory<GoodsReceiptFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'invoice_date' => 'date',
            'total_amount' => 'decimal:2',
            'input_method' => InputMethod::class,
            'ocr_metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * @return HasMany<MedicineBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }
}
