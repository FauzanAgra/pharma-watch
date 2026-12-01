<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Enums\MovementType;
use App\Exceptions\BatchExpiredLockedException;
use App\Exceptions\InsufficientActiveStockException;
use App\Http\Requests\PreviewFefoRequest;
use App\Http\Requests\StoreDispensingRequest;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Services\FefoDispensingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DispensingController extends Controller
{
    public function __construct(
        private readonly FefoDispensingService $fefoService,
    ) {}

    public function index(): Response
    {
        $today = Carbon::today()->toDateString();

        // Single query stock aggregation per medicine (active eligible vs locked expired)
        $stockStats = MedicineBatch::query()
            ->selectRaw(
                'medicine_id,
                SUM(CASE WHEN status = ? AND expired_at > ? THEN current_qty ELSE 0 END) as active_stock,
                SUM(CASE WHEN (status = ? AND expired_at <= ?) OR status = ? THEN current_qty ELSE 0 END) as locked_stock,
                SUM(CASE WHEN status = ? AND expired_at > ? AND current_qty > 0 THEN 1 ELSE 0 END) as active_batches_count',
                [
                    BatchStatus::Active->value,
                    $today,
                    BatchStatus::Active->value,
                    $today,
                    BatchStatus::Quarantined->value,
                    BatchStatus::Active->value,
                    $today,
                ],
            )
            ->where('current_qty', '>', 0)
            ->groupBy('medicine_id')
            ->get()
            ->keyBy('medicine_id');

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'category', 'base_unit'])
            ->map(function (Medicine $med) use ($stockStats): array {
                $stat = $stockStats->get($med->id);

                return [
                    'id' => $med->id,
                    'sku' => $med->sku,
                    'name' => $med->name,
                    'category' => $med->category,
                    'base_unit' => $med->base_unit,
                    'active_stock' => (int) ($stat?->active_stock ?? 0),
                    'locked_stock' => (int) ($stat?->locked_stock ?? 0),
                    'active_batches_count' => (int) ($stat?->active_batches_count ?? 0),
                ];
            });

        $recentDispensings = StockMovement::query()
            ->with([
                'medicine:id,sku,name,base_unit',
                'batch:id,batch_number,expired_at,storage_location_id',
                'batch.storageLocation:id,code',
                'performer:id,name,role',
            ])
            ->where('movement_type', MovementType::OutFefo->value)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (StockMovement $m) => [
                'id' => $m->id,
                'occurred_at' => $m->occurred_at->format('d M Y, H:i'),
                'reference_number' => $m->reference_number ?? '—',
                'sku' => $m->medicine?->sku ?? '—',
                'medicine_name' => $m->medicine?->name ?? '—',
                'base_unit' => $m->medicine?->base_unit ?? 'Unit',
                'batch_number' => $m->batch?->batch_number ?? '—',
                'location_code' => $m->batch?->storageLocation?->code ?? '—',
                'expired_at' => $m->batch?->expired_at?->format('d M Y') ?? '—',
                'qty_out' => abs((int) $m->quantity_delta),
                'balance_before' => (int) $m->balance_before,
                'balance_after' => (int) $m->balance_after,
                'performed_by' => $m->performer?->name ?? '—',
                'notes' => $m->notes ?? '—',
            ]);

        return Inertia::render('dispensing/index', [
            'medicines' => $medicines,
            'recentDispensings' => $recentDispensings,
        ]);
    }

    public function preview(PreviewFefoRequest $request): JsonResponse
    {
        $result = $this->fefoService->previewAllocation(
            medicineId: (int) $request->validated('medicine_id'),
            requestedQty: (int) $request->validated('qty'),
        );

        return response()->json($result);
    }

    public function store(StoreDispensingRequest $request): RedirectResponse
    {
        try {
            $result = $this->fefoService->dispense(
                user: $request->user(),
                medicineId: (int) $request->validated('medicine_id'),
                requestedQty: (int) $request->validated('qty'),
                referenceNumber: $request->validated('reference_number'),
                notes: $request->validated('notes'),
                request: $request,
            );

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => sprintf(
                    'Pengeluaran FEFO %s (%d unit dari %d batch) berhasil dicatat.',
                    $result['reference_number'],
                    $result['total_dispensed'],
                    count($result['allocations']),
                ),
            ]);

            return redirect()->route('dispensing.index');
        } catch (InsufficientActiveStockException|BatchExpiredLockedException $e) {
            return back()->withErrors(['qty' => $e->getMessage()]);
        }
    }
}
