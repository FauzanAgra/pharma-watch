<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\InputMethod;
use App\Enums\MovementType;
use App\Models\GoodsReceipt;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GoodsReceiptService
{
    public function __construct(
        private readonly PriceIntelligenceService $priceIntelligenceService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Persist a multi-row goods receipt atomically along with batches, append-only stock ledger, and audit log.
     *
     * @param  array{
     *     supplier_id: int,
     *     invoice_number: string,
     *     invoice_date: string,
     *     received_at?: string|null,
     *     input_method?: string|null,
     *     temp_invoice_path?: string|null,
     *     ocr_metadata?: array<string, mixed>|null,
     *     notes?: string|null,
     *     items: list<array{
     *         medicine_id: int,
     *         batch_number: string,
     *         expired_at: string,
     *         qty: int,
     *         unit_price: float|int|string,
     *         storage_location_id: int
     *     }>
     * }  $data
     */
    public function create(
        User $user,
        array $data,
        ?UploadedFile $invoiceFile = null,
        ?Request $request = null,
    ): GoodsReceipt {
        return DB::transaction(function () use ($user, $data, $invoiceFile, $request): GoodsReceipt {
            $receivedAt = ! empty($data['received_at'])
                ? Carbon::parse($data['received_at'])
                : Carbon::now();

            $invoiceImagePath = $this->resolveInvoicePath($invoiceFile, $data['temp_invoice_path'] ?? null, $receivedAt);

            $totalAmount = 0.0;
            foreach ($data['items'] as $item) {
                $totalAmount += ((int) $item['qty']) * ((float) $item['unit_price']);
            }
            $totalAmount = round($totalAmount, 2);

            $receiptNumber = $this->generateReceiptNumber($receivedAt);
            $inputMethod = InputMethod::tryFrom((string) ($data['input_method'] ?? 'manual')) ?? InputMethod::Manual;

            $receipt = GoodsReceipt::query()->create([
                'receipt_number' => $receiptNumber,
                'invoice_number' => trim($data['invoice_number']),
                'supplier_id' => (int) $data['supplier_id'],
                'received_by' => $user->id,
                'received_at' => $receivedAt,
                'invoice_date' => $data['invoice_date'],
                'total_amount' => $totalAmount,
                'input_method' => $inputMethod,
                'invoice_image_path' => $invoiceImagePath,
                'ocr_metadata' => $data['ocr_metadata'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $medicineId = (int) $item['medicine_id'];
                $qty = (int) $item['qty'];
                $unitPrice = round((float) $item['unit_price'], 2);
                $subtotal = round($qty * $unitPrice, 2);

                $priceInfo = $this->priceIntelligenceService->evaluatePriceChange($medicineId, $unitPrice);

                $batch = MedicineBatch::query()->create([
                    'medicine_id' => $medicineId,
                    'goods_receipt_id' => $receipt->id,
                    'supplier_id' => (int) $data['supplier_id'],
                    'storage_location_id' => (int) $item['storage_location_id'],
                    'batch_number' => trim($item['batch_number']),
                    'expired_at' => $item['expired_at'],
                    'initial_qty' => $qty,
                    'current_qty' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal_amount' => $subtotal,
                    'price_change_pct' => $priceInfo['price_change_pct'],
                    'status' => BatchStatus::Active,
                ]);

                StockMovement::query()->create([
                    'medicine_id' => $medicineId,
                    'medicine_batch_id' => $batch->id,
                    'movement_type' => MovementType::In,
                    'quantity_delta' => $qty,
                    'balance_before' => 0,
                    'balance_after' => $qty,
                    'unit_price_snapshot' => $unitPrice,
                    'reference_type' => GoodsReceipt::class,
                    'reference_id' => $receipt->id,
                    'reference_number' => $receipt->receipt_number,
                    'performed_by' => $user->id,
                    'notes' => sprintf('Penerimaan faktur %s', $receipt->invoice_number),
                    'occurred_at' => $receivedAt,
                ]);
            }

            $supplierName = Supplier::query()->whereKey($receipt->supplier_id)->value('name') ?? 'Supplier';

            $this->auditLogService->record(
                user: $user,
                action: 'goods_receipt.created',
                auditableType: GoodsReceipt::class,
                auditableId: $receipt->id,
                description: sprintf(
                    'Menyimpan penerimaan %s (%d batch, Rp %s) dari %s.',
                    $receipt->receipt_number,
                    count($data['items']),
                    number_format($totalAmount, 0, ',', '.'),
                    $supplierName,
                ),
                newValues: [
                    'receipt_number' => $receipt->receipt_number,
                    'invoice_number' => $receipt->invoice_number,
                    'input_method' => $inputMethod->value,
                    'items_count' => count($data['items']),
                    'total_amount' => $totalAmount,
                ],
                request: $request,
            );

            return $receipt->load(['supplier', 'receiver', 'batches.medicine', 'batches.storageLocation']);
        });
    }

    private function generateReceiptNumber(Carbon $date): string
    {
        $prefix = 'GR-'.$date->format('Ym').'-';

        $lastReceipt = GoodsReceipt::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('receipt_number')
            ->value('receipt_number');

        $nextSeq = 1;
        if (is_string($lastReceipt)) {
            $suffix = (int) Str::after($lastReceipt, $prefix);
            $nextSeq = $suffix + 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }

    private function resolveInvoicePath(?UploadedFile $invoiceFile, ?string $tempPath, Carbon $date): ?string
    {
        if ($invoiceFile !== null) {
            $dir = 'invoices/'.$date->format('Y/m');
            $filename = Str::uuid()->toString().'.'.$invoiceFile->getClientOriginalExtension();

            return $invoiceFile->storeAs($dir, $filename, 'private') ?: null;
        }

        if (
            is_string($tempPath)
            && str_starts_with($tempPath, 'invoices/')
            && ! str_contains($tempPath, '..')
            && Storage::disk('private')->exists($tempPath)
        ) {
            return $tempPath;
        }

        return null;
    }
}
