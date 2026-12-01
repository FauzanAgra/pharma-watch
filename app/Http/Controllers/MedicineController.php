<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Enums\StorageZone;
use App\Http\Requests\StoreMedicineRequest;
use App\Http\Requests\UpdateMedicineRequest;
use App\Models\Medicine;
use App\Models\StorageLocation;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MedicineController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Medicine::class);

        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');
        $showInactive = $request->boolean('show_inactive', false);

        $medicines = Medicine::query()
            ->with(['defaultLocation:id,code,name,zone'])
            ->withCount([
                'batches as active_batches_count' => fn ($q) => $q
                    ->where('status', BatchStatus::Active)
                    ->where('current_qty', '>', 0),
            ])
            ->withSum([
                'batches as active_stock_qty' => fn ($q) => $q
                    ->where('status', BatchStatus::Active)
                    ->where('current_qty', '>', 0),
            ], 'current_qty')
            ->when(! $showInactive, fn ($q) => $q->where('is_active', true))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%");
            }))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (Medicine $med) => [
                'id' => $med->id,
                'sku' => $med->sku,
                'name' => $med->name,
                'generic_name' => $med->generic_name,
                'category' => $med->category,
                'dosage_form' => $med->dosage_form,
                'base_unit' => $med->base_unit,
                'min_stock_threshold' => $med->min_stock_threshold,
                'storage_requirement' => $med->storage_requirement->value,
                'storage_requirement_label' => $med->storage_requirement->shortLabel(),
                'default_location_id' => $med->default_location_id,
                'default_location' => $med->defaultLocation ? [
                    'id' => $med->defaultLocation->id,
                    'code' => $med->defaultLocation->code,
                    'name' => $med->defaultLocation->name,
                ] : null,
                'active_batches_count' => (int) ($med->active_batches_count ?? 0),
                'active_stock_qty' => (int) ($med->active_stock_qty ?? 0),
                'is_active' => $med->is_active,
            ]);

        $categories = Medicine::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();

        $locations = StorageLocation::query()
            ->where('is_active', true)
            ->where('zone', '!=', StorageZone::Quarantine->value)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'zone'])
            ->map(fn (StorageLocation $loc) => [
                'id' => $loc->id,
                'code' => $loc->code,
                'name' => $loc->name,
                'zone' => $loc->zone->value,
            ]);

        return Inertia::render('medicines/index', [
            'medicines' => $medicines,
            'categories' => $categories,
            'locations' => $locations,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'show_inactive' => $showInactive,
            ],
            'canManage' => $request->user()?->can('create', Medicine::class) ?? false,
        ]);
    }

    public function store(StoreMedicineRequest $request): RedirectResponse
    {
        $medicine = Medicine::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLogService->record(
            user: $request->user(),
            action: 'medicine.created',
            auditableType: Medicine::class,
            auditableId: $medicine->id,
            description: sprintf('Menambahkan master obat %s (%s).', $medicine->name, $medicine->sku),
            newValues: $medicine->only(['sku', 'name', 'category', 'base_unit', 'min_stock_threshold']),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Obat %s (%s) berhasil ditambahkan.', $medicine->name, $medicine->sku),
        ]);

        return back();
    }

    public function update(UpdateMedicineRequest $request, Medicine $medicine): RedirectResponse
    {
        $oldValues = $medicine->only([
            'sku', 'name', 'category', 'base_unit', 'min_stock_threshold', 'storage_requirement', 'is_active',
        ]);

        $medicine->update($request->validated());

        $this->auditLogService->record(
            user: $request->user(),
            action: 'medicine.updated',
            auditableType: Medicine::class,
            auditableId: $medicine->id,
            description: sprintf('Memperbarui master obat %s (%s).', $medicine->name, $medicine->sku),
            oldValues: $oldValues,
            newValues: $medicine->only([
                'sku', 'name', 'category', 'base_unit', 'min_stock_threshold', 'storage_requirement', 'is_active',
            ]),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Data obat %s berhasil diperbarui.', $medicine->name),
        ]);

        return back();
    }
}
