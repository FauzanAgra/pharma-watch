<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PriceIntelligenceController extends Controller
{
    public function index(Request $request): Response
    {
        $selectedMedicineId = $request->integer('medicine_id');

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'category', 'base_unit']);

        $allBatches = MedicineBatch::query()
            ->with([
                'medicine:id,sku,name,category,base_unit',
                'supplier:id,code,name',
                'goodsReceipt:id,receipt_number,invoice_number,invoice_date,received_at',
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        // Build per-medicine supplier comparison rows
        $grouped = $allBatches->groupBy('medicine_id');
        $comparisons = [];
        $spikeAlerts = [];

        foreach ($medicines as $med) {
            $medBatches = $grouped->get($med->id, collect());
            if ($medBatches->isEmpty()) {
                continue;
            }

            // Latest price per supplier for this medicine
            $bySupplier = [];
            foreach ($medBatches as $batch) {
                $bySupplier[$batch->supplier_id] = [
                    'supplier_id' => $batch->supplier_id,
                    'supplier_code' => $batch->supplier?->code ?? '—',
                    'supplier_name' => $batch->supplier?->name ?? '—',
                    'unit_price' => (float) $batch->unit_price,
                    'invoice_date' => $batch->goodsReceipt?->invoice_date?->format('d M Y') ?? $batch->created_at?->format('d M Y'),
                    'batch_number' => $batch->batch_number,
                ];
            }

            $supplierList = array_values($bySupplier);
            usort($supplierList, fn (array $a, array $b) => $a['unit_price'] <=> $b['unit_price']);

            $lowest = $supplierList[0];
            $highest = $supplierList[count($supplierList) - 1];
            $spreadPct = $lowest['unit_price'] > 0
                ? round((($highest['unit_price'] - $lowest['unit_price']) / $lowest['unit_price']) * 100, 1)
                : 0.0;

            /** @var MedicineBatch $latestBatch */
            $latestBatch = $medBatches->last();
            $threshold = (float) config('pharmawatch.price_spike_threshold_pct', 10);

            $comparisons[] = [
                'medicine_id' => $med->id,
                'sku' => $med->sku,
                'medicine_name' => $med->name,
                'category' => $med->category,
                'base_unit' => $med->base_unit,
                'batches_count' => $medBatches->count(),
                'suppliers_count' => count($supplierList),
                'lowest_price' => $lowest['unit_price'],
                'lowest_supplier_code' => $lowest['supplier_code'],
                'highest_price' => $highest['unit_price'],
                'highest_supplier_code' => $highest['supplier_code'],
                'spread_pct' => $spreadPct,
                'latest_price' => (float) $latestBatch->unit_price,
                'latest_change_pct' => $latestBatch->price_change_pct !== null ? (float) $latestBatch->price_change_pct : null,
                'is_latest_spike' => $latestBatch->price_change_pct !== null && (float) $latestBatch->price_change_pct > $threshold,
                'suppliers' => $supplierList,
            ];

            foreach ($medBatches as $batch) {
                if ($batch->price_change_pct !== null && (float) $batch->price_change_pct > $threshold) {
                    $spikeAlerts[] = [
                        'batch_id' => $batch->id,
                        'medicine_id' => $med->id,
                        'sku' => $med->sku,
                        'medicine_name' => $med->name,
                        'batch_number' => $batch->batch_number,
                        'supplier_name' => $batch->supplier?->name ?? '—',
                        'supplier_code' => $batch->supplier?->code ?? '—',
                        'unit_price' => (float) $batch->unit_price,
                        'price_change_pct' => (float) $batch->price_change_pct,
                        'invoice_date' => $batch->goodsReceipt?->invoice_date?->format('d M Y') ?? '—',
                    ];
                }
            }
        }

        usort($comparisons, fn (array $a, array $b) => $b['spread_pct'] <=> $a['spread_pct']);
        usort($spikeAlerts, fn (array $a, array $b) => $b['price_change_pct'] <=> $a['price_change_pct']);

        // Default selected medicine for history chart: highest spread or first with >= 2 batches
        if ($selectedMedicineId <= 0 && count($comparisons) > 0) {
            $multi = collect($comparisons)->first(fn (array $c) => $c['batches_count'] >= 2);
            $selectedMedicineId = (int) ($multi['medicine_id'] ?? $comparisons[0]['medicine_id']);
        }

        $historyPoints = $selectedMedicineId > 0
            ? $grouped->get($selectedMedicineId, collect())
                ->map(fn (MedicineBatch $b) => [
                    'date' => $b->goodsReceipt?->invoice_date?->format('d M y') ?? $b->created_at?->format('d M y'),
                    'batch_number' => $b->batch_number,
                    'supplier_code' => $b->supplier?->code ?? '—',
                    'supplier_name' => $b->supplier?->name ?? '—',
                    'unit_price' => (float) $b->unit_price,
                    'price_change_pct' => $b->price_change_pct !== null ? (float) $b->price_change_pct : null,
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('price-intelligence/index', [
            'comparisons' => $comparisons,
            'spikeAlerts' => array_slice($spikeAlerts, 0, 10),
            'selectedMedicineId' => $selectedMedicineId ?: '',
            'historyPoints' => $historyPoints,
            'thresholdPct' => (float) config('pharmawatch.price_spike_threshold_pct', 10),
        ]);
    }
}
