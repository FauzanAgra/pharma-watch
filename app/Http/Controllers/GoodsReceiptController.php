<?php

namespace App\Http\Controllers;

use App\Enums\StorageZone;
use App\Http\Requests\CheckPriceRequest;
use App\Http\Requests\StoreGoodsReceiptRequest;
use App\Models\GoodsReceipt;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Services\GoodsReceiptService;
use App\Services\InvoiceOcrService;
use App\Services\PriceIntelligenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GoodsReceiptController extends Controller
{
    public function __construct(
        private readonly GoodsReceiptService $goodsReceiptService,
        private readonly PriceIntelligenceService $priceIntelligenceService,
        private readonly InvoiceOcrService $invoiceOcrService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', GoodsReceipt::class);

        $search = trim((string) $request->query('search', ''));
        $supplierId = $request->integer('supplier_id');

        $receipts = GoodsReceipt::query()
            ->with(['supplier:id,code,name', 'receiver:id,name,role'])
            ->withCount('batches')
            ->when($supplierId > 0, fn ($q) => $q->where('supplier_id', $supplierId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            }))
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (GoodsReceipt $r) => [
                'id' => $r->id,
                'receipt_number' => $r->receipt_number,
                'invoice_number' => $r->invoice_number,
                'supplier_name' => $r->supplier?->name ?? '—',
                'supplier_code' => $r->supplier?->code ?? '—',
                'received_by_name' => $r->receiver?->name ?? '—',
                'received_at' => $r->received_at->format('d M Y, H:i'),
                'invoice_date' => $r->invoice_date->format('d M Y'),
                'total_amount' => (float) $r->total_amount,
                'input_method' => $r->input_method->value,
                'input_method_label' => $r->input_method->label(),
                'batches_count' => (int) $r->batches_count,
                'has_invoice_file' => $r->invoice_image_path !== null && Storage::disk('private')->exists($r->invoice_image_path),
                'invoice_url' => $r->invoice_image_path ? route('receiving.stream-invoice', $r) : null,
            ]);

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return Inertia::render('receiving/index', [
            'receipts' => $receipts,
            'suppliers' => $suppliers,
            'filters' => [
                'search' => $search,
                'supplier_id' => $supplierId ?: '',
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', GoodsReceipt::class);

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'return_window_days']);

        // Latest unit price per medicine in 1 clean query (no N+1)
        $latestBatchIds = MedicineBatch::query()
            ->selectRaw('MAX(id) as max_id')
            ->groupBy('medicine_id')
            ->pluck('max_id');

        $latestPrices = MedicineBatch::query()
            ->whereIn('id', $latestBatchIds)
            ->pluck('unit_price', 'medicine_id');

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'base_unit', 'default_location_id'])
            ->map(fn (Medicine $med) => [
                'id' => $med->id,
                'sku' => $med->sku,
                'name' => $med->name,
                'base_unit' => $med->base_unit,
                'default_location_id' => $med->default_location_id,
                'last_unit_price' => isset($latestPrices[$med->id]) ? (float) $latestPrices[$med->id] : null,
            ]);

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

        return Inertia::render('receiving/create', [
            'suppliers' => $suppliers,
            'medicines' => $medicines,
            'locations' => $locations,
            'samples' => $this->invoiceOcrService->sampleCatalog(),
            'priceSpikeThreshold' => (float) config('pharmawatch.price_spike_threshold_pct', 10),
        ]);
    }

    public function store(StoreGoodsReceiptRequest $request): RedirectResponse
    {
        $receipt = $this->goodsReceiptService->create(
            user: $request->user(),
            data: $request->validated(),
            invoiceFile: $request->file('invoice_file'),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf(
                'Penerimaan %s (%d batch) berhasil disimpan ke stok.',
                $receipt->receipt_number,
                $receipt->batches->count(),
            ),
        ]);

        return redirect()->route('receiving.index');
    }

    public function checkPrice(CheckPriceRequest $request): JsonResponse
    {
        $result = $this->priceIntelligenceService->evaluatePriceChange(
            medicineId: (int) $request->validated('medicine_id'),
            newUnitPrice: (float) $request->validated('unit_price'),
        );

        return response()->json($result);
    }

    public function streamInvoice(GoodsReceipt $goodsReceipt): StreamedResponse
    {
        $this->authorize('streamInvoice', $goodsReceipt);

        if (! $goodsReceipt->invoice_image_path || ! Storage::disk('private')->exists($goodsReceipt->invoice_image_path)) {
            abort(404, 'Berkas faktur tidak ditemukan.');
        }

        return Storage::disk('private')->response($goodsReceipt->invoice_image_path);
    }

    public function streamTempInvoice(Request $request): StreamedResponse
    {
        $this->authorize('create', GoodsReceipt::class);

        $path = (string) $request->query('path', '');
        if ($path === '' || ! str_starts_with($path, 'invoices/') || str_contains($path, '..') || ! Storage::disk('private')->exists($path)) {
            abort(404, 'Pratinjau faktur tidak ditemukan.');
        }

        return Storage::disk('private')->response($path);
    }
}
