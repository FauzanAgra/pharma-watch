<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Supplier::class);

        $search = trim((string) $request->query('search', ''));
        $showInactive = $request->boolean('show_inactive', false);

        $suppliers = Supplier::query()
            ->withCount(['goodsReceipts', 'batches'])
            ->when(! $showInactive, fn ($q) => $q->where('is_active', true))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%");
            }))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (Supplier $sup) => [
                'id' => $sup->id,
                'code' => $sup->code,
                'name' => $sup->name,
                'contact_person' => $sup->contact_person,
                'phone' => $sup->phone,
                'email' => $sup->email,
                'address' => $sup->address,
                'return_window_days' => $sup->return_window_days,
                'notes' => $sup->notes,
                'is_active' => $sup->is_active,
                'goods_receipts_count' => (int) $sup->goods_receipts_count,
                'batches_count' => (int) $sup->batches_count,
            ]);

        return Inertia::render('suppliers/index', [
            'suppliers' => $suppliers,
            'filters' => [
                'search' => $search,
                'show_inactive' => $showInactive,
            ],
            'canManage' => $request->user()?->can('create', Supplier::class) ?? false,
        ]);
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLogService->record(
            user: $request->user(),
            action: 'supplier.created',
            auditableType: Supplier::class,
            auditableId: $supplier->id,
            description: sprintf(
                'Menambahkan supplier %s (%s) dengan batas retur H-%d hari.',
                $supplier->name,
                $supplier->code,
                $supplier->return_window_days,
            ),
            newValues: $supplier->only(['code', 'name', 'return_window_days', 'is_active']),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Supplier %s berhasil ditambahkan.', $supplier->name),
        ]);

        return back();
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $oldValues = $supplier->only(['code', 'name', 'return_window_days', 'is_active']);

        $supplier->update($request->validated());

        $this->auditLogService->record(
            user: $request->user(),
            action: 'supplier.updated',
            auditableType: Supplier::class,
            auditableId: $supplier->id,
            description: sprintf(
                'Memperbarui supplier %s (batas retur H-%d hari).',
                $supplier->name,
                $supplier->return_window_days,
            ),
            oldValues: $oldValues,
            newValues: $supplier->only(['code', 'name', 'return_window_days', 'is_active']),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Data supplier %s berhasil diperbarui.', $supplier->name),
        ]);

        return back();
    }
}
