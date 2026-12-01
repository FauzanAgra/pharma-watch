<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockCardController extends Controller
{
    public function index(Request $request): Response
    {
        $medicineId = $request->integer('medicine_id');
        $batchId = $request->integer('batch_id');
        $movementType = trim((string) $request->query('movement_type', ''));
        $search = trim((string) $request->query('search', ''));

        $baseQuery = StockMovement::query()
            ->when($medicineId > 0, fn ($q) => $q->where('medicine_id', $medicineId))
            ->when($batchId > 0, fn ($q) => $q->where('medicine_batch_id', $batchId))
            ->when($movementType !== '', fn ($q) => $q->where('movement_type', $movementType))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('medicine', fn ($mq) => $mq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                    ->orWhereHas('batch', fn ($bq) => $bq->where('batch_number', 'like', "%{$search}%"))
                    ->orWhereHas('performer', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            }));

        $summaryRow = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_rows, SUM(CASE WHEN quantity_delta > 0 THEN quantity_delta ELSE 0 END) as total_in, SUM(CASE WHEN quantity_delta < 0 THEN ABS(quantity_delta) ELSE 0 END) as total_out')
            ->first();

        $movements = $baseQuery
            ->with([
                'medicine:id,sku,name,base_unit',
                'batch:id,batch_number,expired_at,status',
                'performer:id,name,role',
            ])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (StockMovement $m) => [
                'id' => $m->id,
                'occurred_at' => $m->occurred_at->format('d M Y, H:i'),
                'movement_type' => $m->movement_type->value,
                'movement_type_label' => $m->movement_type->label(),
                'is_inbound' => $m->quantity_delta > 0,
                'quantity_delta' => (int) $m->quantity_delta,
                'balance_before' => (int) $m->balance_before,
                'balance_after' => (int) $m->balance_after,
                'unit_price_snapshot' => (float) $m->unit_price_snapshot,
                'reference_number' => $m->reference_number ?? '—',
                'sku' => $m->medicine?->sku ?? '—',
                'medicine_name' => $m->medicine?->name ?? '—',
                'base_unit' => $m->medicine?->base_unit ?? 'Unit',
                'batch_number' => $m->batch?->batch_number ?? '—',
                'expired_at' => $m->batch?->expired_at?->format('d M Y') ?? '—',
                'performed_by' => $m->performer?->name ?? '—',
                'notes' => $m->notes ?? '—',
            ]);

        $medicines = Medicine::query()
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'base_unit']);

        $batches = $medicineId > 0
            ? MedicineBatch::query()
                ->where('medicine_id', $medicineId)
                ->orderBy('expired_at')
                ->get(['id', 'batch_number', 'expired_at', 'current_qty', 'status'])
                ->map(fn (MedicineBatch $b) => [
                    'id' => $b->id,
                    'batch_number' => $b->batch_number,
                    'expired_at' => $b->expired_at->format('d M Y'),
                    'current_qty' => (int) $b->current_qty,
                    'status_label' => $b->status->label(),
                ])
            : [];

        return Inertia::render('stock-card/index', [
            'movements' => $movements,
            'summary' => [
                'total_rows' => (int) ($summaryRow?->total_rows ?? 0),
                'total_in' => (int) ($summaryRow?->total_in ?? 0),
                'total_out' => (int) ($summaryRow?->total_out ?? 0),
            ],
            'medicines' => $medicines,
            'batches' => $batches,
            'movementTypes' => array_map(fn (MovementType $t) => [
                'value' => $t->value,
                'label' => $t->label(),
            ], MovementType::cases()),
            'filters' => [
                'medicine_id' => $medicineId ?: '',
                'batch_id' => $batchId ?: '',
                'movement_type' => $movementType,
                'search' => $search,
            ],
        ]);
    }
}
