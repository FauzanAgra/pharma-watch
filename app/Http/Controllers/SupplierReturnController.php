<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Http\Requests\StoreSupplierReturnRequest;
use App\Models\MedicineBatch;
use App\Models\SupplierReturn;
use App\Services\ExpiryClassificationService;
use App\Services\SupplierReturnService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class SupplierReturnController extends Controller
{
    public function __construct(
        private readonly SupplierReturnService $returnService,
        private readonly ExpiryClassificationService $expiryService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', SupplierReturn::class);

        $today = Carbon::today();
        $returns = SupplierReturn::query()
            ->with([
                'supplier:id,code,name,return_window_days',
                'batch:id,medicine_id,batch_number,expired_at,unit_price,current_qty',
                'batch.medicine:id,sku,name,base_unit',
                'requester:id,name',
                'approver:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (SupplierReturn $r) => [
                'id' => $r->id,
                'return_number' => $r->return_number,
                'supplier_name' => $r->supplier?->name ?? '—',
                'supplier_code' => $r->supplier?->code ?? '—',
                'sku' => $r->batch?->medicine?->sku ?? '—',
                'medicine_name' => $r->batch?->medicine?->name ?? '—',
                'base_unit' => $r->batch?->medicine?->base_unit ?? 'Unit',
                'batch_number' => $r->batch?->batch_number ?? '—',
                'expired_at' => $r->batch?->expired_at?->format('d M Y') ?? '—',
                'quantity' => (int) $r->quantity,
                'estimated_value' => (float) $r->estimated_value,
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'reason' => $r->reason,
                'requested_by' => $r->requester?->name ?? '—',
                'approved_by' => $r->approver?->name,
                'created_at' => $r->created_at?->format('d M Y, H:i') ?? '—',
                'approved_at' => $r->approved_at?->format('d M Y, H:i'),
                'pdf_url' => route('returns.pdf', $r),
            ]);

        // Eligible batches currently within supplier return window
        $eligibleBatches = MedicineBatch::query()
            ->with(['medicine:id,sku,name,base_unit', 'supplier:id,code,name,return_window_days'])
            ->where('status', BatchStatus::Active->value)
            ->where('current_qty', '>', 0)
            ->whereDate('expired_at', '>', $today->toDateString())
            ->orderBy('expired_at')
            ->get()
            ->map(function (MedicineBatch $b) use ($today): ?array {
                $eval = $this->expiryService->evaluateBatch($b, $today);
                if (! $eval['is_return_eligible']) {
                    return null;
                }

                return [
                    'id' => $b->id,
                    'sku' => $b->medicine?->sku ?? '—',
                    'medicine_name' => $b->medicine?->name ?? '—',
                    'base_unit' => $b->medicine?->base_unit ?? 'Unit',
                    'batch_number' => $b->batch_number,
                    'supplier_name' => $b->supplier?->name ?? '—',
                    'supplier_code' => $b->supplier?->code ?? '—',
                    'current_qty' => (int) $b->current_qty,
                    'unit_price' => (float) $b->unit_price,
                    'expired_at' => $b->expired_at->format('d M Y'),
                    'return_deadline' => $eval['return_deadline'] ? Carbon::parse($eval['return_deadline'])->format('d M Y') : '—',
                    'days_to_return_deadline' => $eval['days_to_return_deadline'],
                    'is_return_urgent' => $eval['is_return_urgent'],
                ];
            })
            ->filter()
            ->values();

        return Inertia::render('returns/index', [
            'returns' => $returns,
            'eligibleBatches' => $eligibleBatches,
            'canApprove' => $request->user()?->isPharmacist() ?? false,
            'preselectedBatchId' => $request->integer('batch_id') ?: '',
        ]);
    }

    public function store(StoreSupplierReturnRequest $request): RedirectResponse
    {
        $return = $this->returnService->createDraft(
            user: $request->user(),
            batchId: (int) $request->validated('medicine_batch_id'),
            quantity: (int) $request->validated('quantity'),
            reason: (string) $request->validated('reason'),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Draft Retur %s berhasil diajukan dan menunggu approval Apoteker.', $return->return_number),
        ]);

        return redirect()->route('returns.index');
    }

    public function approve(Request $request, SupplierReturn $supplierReturn): RedirectResponse
    {
        $this->authorize('approve', $supplierReturn);

        $approved = $this->returnService->approve($request->user(), $supplierReturn, $request);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Nota Retur %s disetujui & stok batch telah dikurangi (return_out).', $approved->return_number),
        ]);

        return redirect()->route('returns.index');
    }

    public function reject(Request $request, SupplierReturn $supplierReturn): RedirectResponse
    {
        $this->authorize('reject', $supplierReturn);

        $rejected = $this->returnService->reject($request->user(), $supplierReturn, $request);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Pengajuan Retur %s ditolak.', $rejected->return_number),
        ]);

        return redirect()->route('returns.index');
    }

    public function pdf(SupplierReturn $supplierReturn): HttpResponse
    {
        $this->authorize('downloadPdf', $supplierReturn);

        $supplierReturn->load([
            'supplier',
            'batch.medicine',
            'batch.storageLocation',
            'requester',
            'approver',
        ]);

        $pdf = Pdf::loadView('pdf.nota-retur', [
            'return' => $supplierReturn,
            'printedAt' => Carbon::now()->format('d M Y, H:i'),
        ])->setPaper('a4');

        return $pdf->stream($supplierReturn->return_number.'.pdf');
    }
}
