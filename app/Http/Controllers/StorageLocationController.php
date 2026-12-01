<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Enums\StorageZone;
use App\Http\Requests\StoreStorageLocationRequest;
use App\Http\Requests\UpdateStorageLocationRequest;
use App\Models\StorageLocation;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorageLocationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', StorageLocation::class);

        $zone = (string) $request->query('zone', '');
        $showInactive = $request->boolean('show_inactive', false);

        $locations = StorageLocation::query()
            ->withCount([
                'batches as occupied_batches_count' => fn ($q) => $q
                    ->whereIn('status', [BatchStatus::Active, BatchStatus::Quarantined])
                    ->where('current_qty', '>', 0),
            ])
            ->withSum([
                'batches as occupied_units' => fn ($q) => $q
                    ->whereIn('status', [BatchStatus::Active, BatchStatus::Quarantined])
                    ->where('current_qty', '>', 0),
            ], 'current_qty')
            ->when(! $showInactive, fn ($q) => $q->where('is_active', true))
            ->when($zone !== '', fn ($q) => $q->where('zone', $zone))
            ->orderBy('zone')
            ->orderBy('grid_row')
            ->orderBy('grid_col')
            ->get()
            ->map(function (StorageLocation $loc): array {
                $units = (int) ($loc->occupied_units ?? 0);
                $occupancyPct = $loc->max_capacity_units > 0
                    ? min(100, (int) round(($units / $loc->max_capacity_units) * 100))
                    : 0;

                return [
                    'id' => $loc->id,
                    'code' => $loc->code,
                    'name' => $loc->name,
                    'zone' => $loc->zone->value,
                    'zone_label' => $loc->zone->label(),
                    'zone_short_label' => $loc->zone->shortLabel(),
                    'rack_group' => $loc->rack_group,
                    'grid_row' => $loc->grid_row,
                    'grid_col' => $loc->grid_col,
                    'max_capacity_units' => $loc->max_capacity_units,
                    'temperature_range' => $loc->temperature_range,
                    'is_active' => $loc->is_active,
                    'occupied_batches_count' => (int) ($loc->occupied_batches_count ?? 0),
                    'occupied_units' => $units,
                    'occupancy_pct' => $occupancyPct,
                ];
            });

        $zones = collect(StorageZone::cases())->map(fn (StorageZone $z) => [
            'value' => $z->value,
            'label' => $z->label(),
            'short_label' => $z->shortLabel(),
        ]);

        return Inertia::render('storage-locations/index', [
            'locations' => $locations,
            'zones' => $zones,
            'filters' => [
                'zone' => $zone,
                'show_inactive' => $showInactive,
            ],
            'canManage' => $request->user()?->can('create', StorageLocation::class) ?? false,
        ]);
    }

    public function store(StoreStorageLocationRequest $request): RedirectResponse
    {
        $location = StorageLocation::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLogService->record(
            user: $request->user(),
            action: 'storage_location.created',
            auditableType: StorageLocation::class,
            auditableId: $location->id,
            description: sprintf(
                'Menambahkan lokasi rak %s (%s · Baris %d Kolom %d).',
                $location->code,
                $location->zone->shortLabel(),
                $location->grid_row,
                $location->grid_col,
            ),
            newValues: $location->only(['code', 'name', 'zone', 'grid_row', 'grid_col', 'max_capacity_units']),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Lokasi rak %s berhasil ditambahkan.', $location->code),
        ]);

        return back();
    }

    public function update(UpdateStorageLocationRequest $request, StorageLocation $storageLocation): RedirectResponse
    {
        $oldValues = $storageLocation->only(['code', 'name', 'zone', 'grid_row', 'grid_col', 'max_capacity_units', 'is_active']);

        $storageLocation->update($request->validated());

        $this->auditLogService->record(
            user: $request->user(),
            action: 'storage_location.updated',
            auditableType: StorageLocation::class,
            auditableId: $storageLocation->id,
            description: sprintf('Memperbarui lokasi rak %s (%s).', $storageLocation->code, $storageLocation->name),
            oldValues: $oldValues,
            newValues: $storageLocation->only(['code', 'name', 'zone', 'grid_row', 'grid_col', 'max_capacity_units', 'is_active']),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Lokasi rak %s berhasil diperbarui.', $storageLocation->code),
        ]);

        return back();
    }
}
