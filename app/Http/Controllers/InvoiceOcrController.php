<?php

namespace App\Http\Controllers;

use App\Exceptions\OcrUnavailableException;
use App\Http\Requests\ScanInvoiceRequest;
use App\Models\GoodsReceipt;
use App\Services\InvoiceOcrService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceOcrController extends Controller
{
    public function __construct(
        private readonly InvoiceOcrService $invoiceOcrService,
    ) {}

    public function scan(ScanInvoiceRequest $request): JsonResponse
    {
        try {
            $sampleId = $request->validated('sample_id');
            if (is_string($sampleId) && $sampleId !== '') {
                return response()->json($this->invoiceOcrService->scanSample($sampleId));
            }

            $file = $request->file('invoice_file');
            if ($file === null) {
                return response()->json(['message' => 'Berkas faktur tidak ditemukan.'], 422);
            }

            return response()->json($this->invoiceOcrService->scanUploadedFile($file));
        } catch (OcrUnavailableException $e) {
            return response()->json([
                'fallback' => true,
                'fallback_message' => $e->getMessage(),
                'items' => [],
            ], 200);
        }
    }

    public function sampleAsset(string $sampleId): BinaryFileResponse
    {
        $this->authorize('create', GoodsReceipt::class);

        if (! in_array($sampleId, ['sample_kimia_farma', 'sample_enseval', 'sample_bina_san_prima'], true)) {
            abort(404);
        }

        $path = resource_path("demo-invoices/{$sampleId}.svg");
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, ['Content-Type' => 'image/svg+xml']);
    }
}
