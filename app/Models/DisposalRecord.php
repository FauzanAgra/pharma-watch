<?php

namespace App\Models;

use App\Enums\DisposalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposalRecord extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'disposal_number',
        'medicine_batch_id',
        'quantity',
        'loss_value',
        'status',
        'disposal_method',
        'witness_name',
        'witness_role',
        'evidence_photo_path',
        'notes',
        'quarantined_by',
        'approved_by',
        'quarantined_at',
        'disposed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'loss_value' => 'decimal:2',
            'status' => DisposalStatus::class,
            'quarantined_at' => 'datetime',
            'disposed_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'medicine_batch_id');
    }

    public function quarantinist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quarantined_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
