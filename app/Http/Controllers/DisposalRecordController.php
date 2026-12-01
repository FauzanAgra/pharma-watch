<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Http\Requests\ExecuteDisposalRequest;
use App\Http\Requests\StoreQuarantineRequest;
use App\Models\DisposalRecord;
use App\Models\MedicineBatch;
use App\Services\DisposalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DisposalRecordController extends Controller
{
    public function __construct(
        private readonly DisposalService $disposalService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', DisposalRecord::class);

        $today = Carbon::today();

        $records = DisposalRecord::query()
            ->with([
                'batch:id,medicine_id,supplier_id,storage_location_id,batch_number,expired_at,unit_price',
                'batch.medicine:id,sku,name,base_unit',
                'batch.supplier:id,code,name',
                'batch.storageLocation:id,code',
                'quarantinist:id,name',
                'approver:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (DisposalRecord $r) => [
                'id' => $r->id,
                'disposal_number' => $r->disposal_number,
                'sku' => $r->batch?->medicine?->sku ?? '—',
                'medicine_name' => $r->batch?->medicine?->name ?? '—',
                'base_unit' => $r->batch?->medicine?->base_unit ?? 'Unit',
                'batch_number' => $r->batch?->batch_number ?? '—',
                'supplier_name' => $r->batch?->supplier?->name ?? '—',
                'location_code' => $r->batch?->storageLocation?->code ?? '—',
                'expired_at' => $r->batch?->expired_at?->format('d M Y') ?? '—',
                'quantity' => (int) $r->quantity,
                'loss_value' => (float) $r->loss_value,
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'disposal_method' => $r->disposal_method,
                'witness_name' => $r->witness_name,
                'witness_role' => $r->witness_role,
                'notes' => $r->notes,
                'quarantined_by' => $r->quarantinist?->name ?? '—',
                'approved_by' => $r->approver?->name,
                'quarantined_at' => $r->quarantined_at->format('d M Y, H:i'),
                'disposed_at' => $r->disposed_at?->format('d M Y, H:i'),
                'has_evidence' => $r->evidence_photo_path !== null && Storage::disk('private')->exists($r->evidence_photo_path),
                'evidence_url' => $r->evidence_photo_path ? route('disposals.evidence', $r) : null,
                'pdf_url' => route('disposals.pdf', $r),
            ]);

        // Expired (or near-expired missed-window) active batches ready for quarantine
        $expiredCandidates = MedicineBatch::query()
            ->with(['medicine:id,sku,name,base_unit', 'storageLocation:id,code', 'supplier:id,code,name'])
            ->where('status', BatchStatus::Active->value)
            ->where('current_qty', '>', 0)
            ->whereDate('expired_at', '<=', $today->toDateString())
            ->orderBy('expired_at')
            ->get()
            ->map(fn (MedicineBatch $b) => [
                'id' => $b->id,
                'sku' => $b->medicine?->sku ?? '—',
                'medicine_name' => $b->medicine?->name ?? '—',
                'base_unit' => $b->medicine?->base_unit ?? 'Unit',
                'batch_number' => $b->batch_number,
                'location_code' => $b->storageLocation?->code ?? '—',
                'supplier_code' => $b->supplier?->code ?? '—',
                'current_qty' => (int) $b->current_qty,
                'loss_value' => round((int) $b->current_qty * (float) $b->unit_price, 2),
                'expired_at' => $b->expired_at->format('d M Y'),
                'days_overdue' => abs((int) $today->diffInDays($b->expired_at, false)),
            ]);

        return Inertia::render('disposals/index', [
            'records' => $records,
            'expiredCandidates' => $expiredCandidates,
            'canDispose' => $request->user()?->isPharmacist() ?? false,
        ]);
    }

    public function quarantine(StoreQuarantineRequest $request): RedirectResponse
    {
        $record = $this->disposalService->moveToQuarantine(
            user: $request->user(),
            batchId: (int) $request->validated('medicine_batch_id'),
            notes: $request->validated('notes'),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Batch dipindahkan ke Zona Karantina (%s).', $record->disposal_number),
        ]);

        return redirect()->route('disposals.index');
    }

    public function dispose(ExecuteDisposalRequest $request, DisposalRecord $disposalRecord): RedirectResponse
    {
        $record = $this->disposalService->executeDisposal(
            pharmacist: $request->user(),
            record: $disposalRecord,
            disposalMethod: (string) $request->validated('disposal_method'),
            witnessName: (string) $request->validated('witness_name'),
            witnessRole: (string) $request->validated('witness_role'),
            notes: $request->validated('notes'),
            evidencePhoto: $request->file('evidence_photo'),
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Berita Acara Pemusnahan %s berhasil disahkan & stok tercatat disposal_out.', $record->disposal_number),
        ]);

        return redirect()->route('disposals.index');
    }

    public function pdf(DisposalRecord $disposalRecord): HttpResponse
    {
        $this->authorize('downloadPdf', $disposalRecord);

        $disposalRecord->load([
            'batch.medicine',
            'batch.supplier',
            'batch.storageLocation',
            'quarantinist',
            'approver',
        ]);

        $pdf = Pdf::loadView('pdf.berita-acara-pemusnahan', [
            'record' => $disposalRecord,
            'printedAt' => Carbon::now()->format('d M Y, H:i'),
        ])->setPaper('a4');

        return $pdf->stream($disposalRecord->disposal_number.'.pdf');
    }

    public function streamEvidence(DisposalRecord $disposalRecord): StreamedResponse
    {
        $this->authorize('viewEvidence', $disposalRecord);

        if (! $disposalRecord->evidence_photo_path || ! Storage::disk('private')->exists($disposalRecord->evidence_photo_path)) {
            abort(404, 'Bukti foto pemusnahan tidak ditemukan.');
        }

        return Storage::disk('private')->response($disposalRecord->evidence_photo_path);
    }
}
