<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Enums\ExpiryTier;
use App\Enums\StorageZone;
use App\Models\MedicineBatch;
use App\Models\StorageLocation;
use App\Services\DeadstockService;
use App\Services\ExpiryClassificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpiryRadarController extends Controller
{
    public function __construct(
        private readonly ExpiryClassificationService $expiryService,
        private readonly DeadstockService $deadstockService,
    ) {}

    public function index(Request $request): Response
    {
        $today = Carbon::today();
        $tierFilter = (string) $request->query('tier', 'all');
        $search = trim((string) $request->query('search', ''));
        $monthFilter = trim((string) $request->query('month', ''));
        $zoneFilter = (string) $request->query('zone', 'all');
        $deadstockOnly = $request->boolean('deadstock');
        $returnFilter = (string) $request->query('return_window', 'all');
        $locationId = $request->integer('location_id');

        $allBatches = MedicineBatch::query()
            ->with([
                'medicine:id,sku,name,category,base_unit',
                'supplier:id,code,name,return_window_days',
                'storageLocation:id,code,name,zone',
            ])
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Quarantined->value])
            ->where('current_qty', '>', 0)
            ->orderBy('expired_at')
            ->orderBy('id')
            ->get();

        $deadstockMap = $this->deadstockService->evaluateBatches($allBatches, $today);

        $tierSummary = [
            ExpiryTier::Expired->value => ['count' => 0, 'value' => 0.0, 'qty' => 0],
            ExpiryTier::Critical->value => ['count' => 0, 'value' => 0.0, 'qty' => 0],
            ExpiryTier::Warning->value => ['count' => 0, 'value' => 0.0, 'qty' => 0],
            ExpiryTier::Safe->value => ['count' => 0, 'value' => 0.0, 'qty' => 0],
        ];

        $rupiahAtRisk = 0.0;
        $deadstockCount = 0;
        $deadstockWasteValue = 0.0;
        $returnUrgentCount = 0;

        $enriched = [];

        foreach ($allBatches as $batch) {
            $eval = $this->expiryService->evaluateBatch($batch, $today);
            $deadstock = $deadstockMap[$batch->id] ?? [
                'avg_daily_burn' => 0.0,
                'total_90d_out' => 0,
                'cumulative_earlier_stock' => 0,
                'projected_demand_until_ed' => 0,
                'available_demand_for_batch' => 0,
                'projected_waste_qty' => 0,
                'projected_waste_value' => 0.0,
                'is_zero_movement_30d' => false,
                'is_deadstock_risk' => false,
                'reason' => null,
            ];

            $tierKey = $eval['expiry_tier']->value;
            $tierSummary[$tierKey]['count']++;
            $tierSummary[$tierKey]['value'] = round($tierSummary[$tierKey]['value'] + $eval['stock_value'], 2);
            $tierSummary[$tierKey]['qty'] += (int) $batch->current_qty;

            if ($eval['is_at_risk']) {
                $rupiahAtRisk = round($rupiahAtRisk + $eval['stock_value'], 2);
            }

            if ($deadstock['is_deadstock_risk']) {
                $deadstockCount++;
                $deadstockWasteValue = round($deadstockWasteValue + $deadstock['projected_waste_value'], 2);
            }

            if ($eval['is_return_urgent']) {
                $returnUrgentCount++;
            }

            $enriched[] = [
                'id' => $batch->id,
                'medicine_id' => $batch->medicine_id,
                'sku' => $batch->medicine?->sku ?? '—',
                'medicine_name' => $batch->medicine?->name ?? '—',
                'category' => $batch->medicine?->category ?? '—',
                'base_unit' => $batch->medicine?->base_unit ?? 'Unit',
                'batch_number' => $batch->batch_number,
                'supplier_name' => $batch->supplier?->name ?? '—',
                'supplier_code' => $batch->supplier?->code ?? '—',
                'return_window_days' => (int) ($batch->supplier?->return_window_days ?? 0),
                'location_id' => $batch->storage_location_id,
                'location_code' => $batch->storageLocation?->code ?? '—',
                'location_name' => $batch->storageLocation?->name ?? '—',
                'zone' => $batch->storageLocation?->zone->value ?? StorageZone::Ambient->value,
                'zone_label' => $batch->storageLocation?->zone->label() ?? 'Rak Reguler',
                'status' => $batch->status->value,
                'status_label' => $batch->status->label(),
                'expired_at' => $batch->expired_at->toDateString(),
                'expired_at_formatted' => $batch->expired_at->format('d M Y'),
                'expiry_month' => $batch->expired_at->format('Y-m'),
                'days_until_expiry' => $eval['days_until_expiry'],
                'expiry_tier' => $tierKey,
                'expiry_tier_label' => $eval['expiry_tier']->label(),
                'initial_qty' => (int) $batch->initial_qty,
                'current_qty' => (int) $batch->current_qty,
                'stock_pct' => $batch->initial_qty > 0 ? min(100, (int) round(($batch->current_qty / $batch->initial_qty) * 100)) : 0,
                'unit_price' => (float) $batch->unit_price,
                'stock_value' => $eval['stock_value'],
                'is_at_risk' => $eval['is_at_risk'],
                'is_expired_locked' => $eval['is_expired_locked'],
                'return_deadline' => $eval['return_deadline'],
                'return_deadline_formatted' => $eval['return_deadline'] ? Carbon::parse($eval['return_deadline'])->format('d M Y') : null,
                'days_to_return_deadline' => $eval['days_to_return_deadline'],
                'is_return_eligible' => $eval['is_return_eligible'],
                'is_return_urgent' => $eval['is_return_urgent'],
                'is_return_missed' => $eval['is_return_missed'],
                'deadstock' => $deadstock,
            ];
        }

        // Apply active filters deterministically
        $filtered = array_values(array_filter($enriched, function (array $row) use (
            $tierFilter,
            $search,
            $monthFilter,
            $zoneFilter,
            $deadstockOnly,
            $returnFilter,
            $locationId,
        ): bool {
            if ($tierFilter !== 'all' && $tierFilter !== '' && $row['expiry_tier'] !== $tierFilter) {
                return false;
            }

            if ($monthFilter !== '' && $row['expiry_month'] !== $monthFilter) {
                return false;
            }

            if ($zoneFilter !== 'all' && $zoneFilter !== '' && $row['zone'] !== $zoneFilter) {
                return false;
            }

            if ($locationId > 0 && $row['location_id'] !== $locationId) {
                return false;
            }

            if ($deadstockOnly && ! $row['deadstock']['is_deadstock_risk']) {
                return false;
            }

            if ($returnFilter === 'urgent' && ! $row['is_return_urgent']) {
                return false;
            }

            if ($returnFilter === 'eligible' && ! $row['is_return_eligible']) {
                return false;
            }

            if ($search !== '') {
                $needle = Str::lower($search);
                $haystack = Str::lower(implode(' ', [
                    $row['sku'],
                    $row['medicine_name'],
                    $row['batch_number'],
                    $row['supplier_name'],
                    $row['location_code'],
                    $row['category'],
                ]));

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        }));

        $activeLocation = $locationId > 0
            ? StorageLocation::query()->whereKey($locationId)->first(['id', 'code', 'name'])
            : null;

        // Build monthly calendar map (YYYY-MM => daily expiry counts & values) for W2-007
        $calendarDays = [];
        foreach ($enriched as $row) {
            $dateKey = $row['expired_at'];
            if (! isset($calendarDays[$dateKey])) {
                $calendarDays[$dateKey] = [
                    'date' => $dateKey,
                    'month' => $row['expiry_month'],
                    'batch_count' => 0,
                    'total_qty' => 0,
                    'total_value' => 0.0,
                    'worst_tier' => $row['expiry_tier'],
                ];
            }
            $calendarDays[$dateKey]['batch_count']++;
            $calendarDays[$dateKey]['total_qty'] += $row['current_qty'];
            $calendarDays[$dateKey]['total_value'] = round($calendarDays[$dateKey]['total_value'] + $row['stock_value'], 2);
            if (ExpiryTier::from($row['expiry_tier'])->severity() > ExpiryTier::from($calendarDays[$dateKey]['worst_tier'])->severity()) {
                $calendarDays[$dateKey]['worst_tier'] = $row['expiry_tier'];
            }
        }

        return Inertia::render('expiry-radar/index', [
            'batches' => $filtered,
            'calendarDays' => array_values($calendarDays),
            'summary' => [
                'total_batches' => count($enriched),
                'filtered_batches' => count($filtered),
                'rupiah_at_risk' => $rupiahAtRisk,
                'deadstock_count' => $deadstockCount,
                'deadstock_waste_value' => $deadstockWasteValue,
                'return_urgent_count' => $returnUrgentCount,
                'tiers' => $tierSummary,
            ],
            'zones' => array_map(fn (StorageZone $z) => [
                'value' => $z->value,
                'label' => $z->label(),
            ], StorageZone::cases()),
            'activeLocation' => $activeLocation,
            'filters' => [
                'tier' => $tierFilter,
                'search' => $search,
                'month' => $monthFilter,
                'zone' => $zoneFilter,
                'deadstock' => $deadstockOnly,
                'return_window' => $returnFilter,
                'location_id' => $locationId ?: '',
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $today = Carbon::today();
        $tierFilter = (string) $request->query('tier', 'all');

        $batches = MedicineBatch::query()
            ->with(['medicine:id,sku,name,category,base_unit', 'supplier:id,code,name,return_window_days', 'storageLocation:id,code,name'])
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Quarantined->value])
            ->where('current_qty', '>', 0)
            ->orderBy('expired_at')
            ->orderBy('id')
            ->get();

        $deadstockMap = $this->deadstockService->evaluateBatches($batches, $today);
        $filename = 'pharmawatch-expiry-radar-'.$today->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($batches, $deadstockMap, $today, $tierFilter): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Excel import
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'SKU',
                'Nama Obat',
                'No. Batch',
                'Rak',
                'Supplier (PBF)',
                'Tanggal ED',
                'Sisa Hari',
                'Tier Kadaluarsa',
                'Stok Tersedia',
                'Satuan',
                'Harga Satuan (Rp)',
                'Nilai Aset (Rp)',
                'Batas Retur PBF',
                'Risiko Deadstock',
                'Proyeksi Terbuang',
            ]);

            foreach ($batches as $batch) {
                $eval = $this->expiryService->evaluateBatch($batch, $today);
                if ($tierFilter !== 'all' && $tierFilter !== '' && $eval['expiry_tier']->value !== $tierFilter) {
                    continue;
                }
                $ds = $deadstockMap[$batch->id] ?? null;

                fputcsv($handle, [
                    $batch->medicine?->sku ?? '',
                    $batch->medicine?->name ?? '',
                    $batch->batch_number,
                    $batch->storageLocation?->code ?? '',
                    $batch->supplier?->name ?? '',
                    $batch->expired_at->toDateString(),
                    $eval['days_until_expiry'],
                    $eval['expiry_tier']->label(),
                    $batch->current_qty,
                    $batch->medicine?->base_unit ?? '',
                    number_format((float) $batch->unit_price, 2, '.', ''),
                    number_format($eval['stock_value'], 2, '.', ''),
                    $eval['return_deadline'] ?? '',
                    ($ds['is_deadstock_risk'] ?? false) ? 'Ya' : 'Tidak',
                    $ds['projected_waste_qty'] ?? 0,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
