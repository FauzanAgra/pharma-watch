<?php

namespace App\Services;

use App\Exceptions\OcrUnavailableException;
use App\Models\Medicine;
use App\Models\StorageLocation;
use App\Models\Supplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InvoiceOcrService
{
    public function __construct(
        private readonly PriceIntelligenceService $priceIntelligenceService,
    ) {}

    /**
     * Metadata list for the 3 curated Indonesian PBF sample invoices shown in Hybrid Demo UI.
     *
     * @return list<array{id: string, label: string, supplier_name: string, items_count: int, highlight: string}>
     */
    public function sampleCatalog(): array
    {
        return [
            [
                'id' => 'sample_kimia_farma',
                'label' => 'Kimia Farma (4 Item)',
                'supplier_name' => 'PT Kimia Farma Trading & Distribution',
                'items_count' => 4,
                'highlight' => '1 harga naik >10% & 1 baris perlu verifikasi OCR',
            ],
            [
                'id' => 'sample_enseval',
                'label' => 'Enseval Cold Chain (3 Item)',
                'supplier_name' => 'PT Enseval Putera Megatrading',
                'items_count' => 3,
                'highlight' => 'Produk kulkas 2–8°C + lonjakan harga Insulin',
            ],
            [
                'id' => 'sample_bina_san_prima',
                'label' => 'Bina San Prima (3 Item)',
                'supplier_name' => 'PT Bina San Prima',
                'items_count' => 3,
                'highlight' => 'Deteksi ED pendek (< 6 bln) & kenaikan harga',
            ],
        ];
    }

    /**
     * Return structured OCR extraction payload for one of the curated demo samples.
     *
     * @return array<string, mixed>
     */
    public function scanSample(string $sampleId): array
    {
        $today = Carbon::today();
        $suffix = $today->format('md').'-'.random_int(10, 99);

        $samples = [
            'sample_kimia_farma' => [
                'supplier_code' => 'PBF-KF',
                'supplier_guess' => 'PT Kimia Farma Trading & Distribution',
                'invoice_number' => 'KF-INV-'.$today->format('Y').'-'.$suffix,
                'invoice_date' => $today->toDateString(),
                'overall_confidence' => 0.94,
                'items' => [
                    ['sku' => 'OBT-PCM500', 'raw_name' => 'Paracetamol 500mg Tablet Strip', 'batch_number' => 'PCM-2612X', 'expired_at' => $today->copy()->addMonths(18)->toDateString(), 'qty' => 40, 'unit_price' => 9400, 'confidence' => 0.98, 'needs_review' => false],
                    ['sku' => 'OBT-AMX500', 'raw_name' => 'Amoxicillin Trihydrate 500mg Kaplet', 'batch_number' => 'AMX-2612Y', 'expired_at' => $today->copy()->addMonths(16)->toDateString(), 'qty' => 35, 'unit_price' => 19600, 'confidence' => 0.81, 'needs_review' => true],
                    ['sku' => 'OBT-MET500', 'raw_name' => 'Metformin HCl 500mg Strip', 'batch_number' => 'MET-2612Z', 'expired_at' => $today->copy()->addMonths(20)->toDateString(), 'qty' => 50, 'unit_price' => 8100, 'confidence' => 0.97, 'needs_review' => false],
                    ['sku' => 'OBT-DZP5', 'raw_name' => 'Diazepam 5mg Tablet (Psikotropika)', 'batch_number' => 'DZP-2612K', 'expired_at' => $today->copy()->addMonths(15)->toDateString(), 'qty' => 15, 'unit_price' => 25000, 'confidence' => 0.94, 'needs_review' => false],
                ],
            ],
            'sample_enseval' => [
                'supplier_code' => 'PBF-ENS',
                'supplier_guess' => 'PT Enseval Putera Megatrading',
                'invoice_number' => 'ENS-CC-'.$today->format('Y').'-'.$suffix,
                'invoice_date' => $today->toDateString(),
                'overall_confidence' => 0.92,
                'items' => [
                    ['sku' => 'OBT-INS100', 'raw_name' => 'Insulin Glargine 100 IU/mL Pen (2–8°C)', 'batch_number' => 'INS-2612C', 'expired_at' => $today->copy()->addMonths(14)->toDateString(), 'qty' => 20, 'unit_price' => 189000, 'confidence' => 0.83, 'needs_review' => true],
                    ['sku' => 'OBT-PRB10', 'raw_name' => 'Probiotik Lacto-B Sachet Box', 'batch_number' => 'PRB-2612E', 'expired_at' => $today->copy()->addMonths(16)->toDateString(), 'qty' => 25, 'unit_price' => 65000, 'confidence' => 0.96, 'needs_review' => false],
                    ['sku' => 'OBT-CFX200', 'raw_name' => 'Cefixime Trihydrate 200mg Kapsul', 'batch_number' => 'CFX-2612E', 'expired_at' => $today->copy()->addMonths(19)->toDateString(), 'qty' => 30, 'unit_price' => 42500, 'confidence' => 0.98, 'needs_review' => false],
                ],
            ],
            'sample_bina_san_prima' => [
                'supplier_code' => 'PBF-BSP',
                'supplier_guess' => 'PT Bina San Prima',
                'invoice_number' => 'BSP-INV-'.$today->format('Y').'-'.$suffix,
                'invoice_date' => $today->copy()->subDay()->toDateString(),
                'overall_confidence' => 0.91,
                'items' => [
                    ['sku' => 'OBT-OMP20', 'raw_name' => 'Omeprazole 20mg Kapsul Strip', 'batch_number' => 'OMP-2612B', 'expired_at' => $today->copy()->addMonths(15)->toDateString(), 'qty' => 30, 'unit_price' => 29500, 'confidence' => 0.78, 'needs_review' => true],
                    ['sku' => 'OBT-SAL2', 'raw_name' => 'Salbutamol Nebulizer 2.5mg Ampul', 'batch_number' => 'SAL-2612S', 'expired_at' => $today->copy()->addDays(145)->toDateString(), 'qty' => 20, 'unit_price' => 33500, 'confidence' => 0.95, 'needs_review' => true],
                    ['sku' => 'OBT-ANT100', 'raw_name' => 'Antasida Doen Suspensi 60mL Botol', 'batch_number' => 'ANT-2612B', 'expired_at' => $today->copy()->addMonths(21)->toDateString(), 'qty' => 25, 'unit_price' => 15200, 'confidence' => 0.97, 'needs_review' => false],
                ],
            ],
        ];

        if (! isset($samples[$sampleId])) {
            throw new OcrUnavailableException('Contoh faktur tidak ditemukan.');
        }

        $sample = $samples[$sampleId];
        $supplier = Supplier::query()->where('code', $sample['supplier_code'])->first();
        $defaultFallbackLocationId = StorageLocation::query()->where('is_active', true)->orderBy('id')->value('id');

        $items = [];
        foreach ($sample['items'] as $row) {
            $medicine = Medicine::query()->where('sku', $row['sku'])->first();
            $medicineId = $medicine?->id;
            $priceCheck = $medicineId
                ? $this->priceIntelligenceService->evaluatePriceChange($medicineId, (float) $row['unit_price'])
                : null;

            $items[] = [
                'raw_name' => $row['raw_name'],
                'matched_medicine_id' => $medicineId,
                'batch_number' => $row['batch_number'],
                'expired_at' => $row['expired_at'],
                'qty' => $row['qty'],
                'unit_price' => $row['unit_price'],
                'storage_location_id' => $medicine?->default_location_id ?? $defaultFallbackLocationId,
                'confidence' => $row['confidence'],
                'needs_review' => $row['needs_review'] || ($priceCheck['is_spike'] ?? false),
                'price_check' => $priceCheck,
            ];
        }

        return [
            'source' => 'demo_sample',
            'sample_id' => $sampleId,
            'overall_confidence' => $sample['overall_confidence'],
            'supplier_id' => $supplier?->id,
            'supplier_guess' => $sample['supplier_guess'],
            'invoice_number' => $sample['invoice_number'],
            'invoice_date' => $sample['invoice_date'],
            'preview_url' => route('receiving.demo-sample-asset', ['sampleId' => $sampleId]),
            'temp_invoice_path' => null,
            'items' => $items,
        ];
    }

    /**
     * Store uploaded invoice privately and extract structured fields using Gemini Vision API.
     *
     * @return array<string, mixed>
     */
    public function scanUploadedFile(UploadedFile $file): array
    {
        $dir = 'invoices/'.Carbon::now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$file->getClientOriginalExtension();
        $storedPath = $file->storeAs($dir, $filename, 'private');

        if (! $storedPath) {
            throw new OcrUnavailableException('Gagal menyimpan berkas faktur ke penyimpanan privat.');
        }

        $previewUrl = route('receiving.temp-invoice', ['path' => $storedPath]);
        $apiKey = (string) config('pharmawatch.gemini.api_key', '');

        if ($apiKey === '') {
            return [
                'source' => 'manual_fallback',
                'fallback' => true,
                'fallback_message' => 'GEMINI_API_KEY belum dikonfigurasi di .env. Gambar faktur tetap ditampilkan di panel kiri agar Anda bisa mengisi form di kanan atau mencoba Contoh Faktur bawaan.',
                'overall_confidence' => null,
                'supplier_id' => null,
                'supplier_guess' => null,
                'invoice_number' => null,
                'invoice_date' => Carbon::today()->toDateString(),
                'preview_url' => $previewUrl,
                'temp_invoice_path' => $storedPath,
                'items' => [],
            ];
        }

        $model = (string) config('pharmawatch.gemini.model', 'gemini-2.5-flash');
        $timeout = (int) config('pharmawatch.gemini.timeout_seconds', 15);
        $mimeType = $file->getMimeType() ?: 'image/jpeg';
        $base64 = base64_encode((string) file_get_contents($file->getRealPath()));

        $prompt = <<<'PROMPT'
Anda adalah sistem OCR ekstraksi faktur distributor farmasi (PBF) Indonesia.
Ekstrak data dari faktur ini ke JSON valid dengan struktur persis:
{
  "supplier_guess": "string|null",
  "invoice_number": "string|null",
  "invoice_date": "YYYY-MM-DD|null",
  "overall_confidence": 0.0-1.0,
  "items": [
    {
      "raw_name": "nama obat pada faktur",
      "batch_number": "nomor batch/lot",
      "expired_at": "YYYY-MM-DD",
      "qty": integer,
      "unit_price": number,
      "confidence": 0.0-1.0
    }
  ]
}
Kembalikan HANYA JSON tanpa markdown.
PROMPT;

        try {
            $response = Http::timeout($timeout)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post(
                    sprintf('https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s', $model, $apiKey),
                    [
                        'contents' => [[
                            'parts' => [
                                ['text' => $prompt],
                                [
                                    'inline_data' => [
                                        'mime_type' => $mimeType,
                                        'data' => $base64,
                                    ],
                                ],
                            ],
                        ]],
                        'generationConfig' => [
                            'responseMimeType' => 'application/json',
                            'temperature' => 0.1,
                        ],
                    ],
                );

            if (! $response->successful()) {
                Log::warning('Gemini Vision OCR non-2xx response', ['status' => $response->status()]);

                return $this->buildFallbackResponse(
                    $previewUrl,
                    $storedPath,
                    'Layanan Gemini Vision sedang sibuk atau menolak permintaan. Gambar faktur tetap tampil di panel kiri untuk pengisian manual.',
                );
            }

            $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            $parsed = json_decode($rawText, true);

            if (! is_array($parsed) || ! isset($parsed['items']) || ! is_array($parsed['items'])) {
                return $this->buildFallbackResponse(
                    $previewUrl,
                    $storedPath,
                    'Format respons AI OCR tidak dapat diproses. Silakan lanjutkan pengisian manual atau gunakan Contoh Faktur.',
                );
            }

            return $this->normalizeGeminiPayload($parsed, $previewUrl, $storedPath);
        } catch (\Throwable $e) {
            Log::warning('Gemini Vision OCR request failed', ['error' => $e->getMessage()]);

            return $this->buildFallbackResponse(
                $previewUrl,
                $storedPath,
                'Koneksi ke Gemini Vision API timeout atau gagal. Gambar faktur tetap tampil di panel kiri untuk verifikasi manual.',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private function normalizeGeminiPayload(array $parsed, string $previewUrl, string $storedPath): array
    {
        $suppliers = Supplier::query()->where('is_active', true)->get(['id', 'name', 'code']);
        $medicines = Medicine::query()->where('is_active', true)->get(['id', 'name', 'generic_name', 'sku', 'default_location_id']);
        $fallbackLocationId = StorageLocation::query()->where('is_active', true)->orderBy('id')->value('id');

        $supplierGuess = isset($parsed['supplier_guess']) ? (string) $parsed['supplier_guess'] : null;
        $matchedSupplierId = null;
        if ($supplierGuess) {
            $needle = Str::lower($supplierGuess);
            $matched = $suppliers->first(fn (Supplier $s) => str_contains(Str::lower($s->name), $needle) || str_contains($needle, Str::lower($s->name)));
            $matchedSupplierId = $matched?->id;
        }

        $items = [];
        foreach ($parsed['items'] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rawName = (string) ($row['raw_name'] ?? '');
            $matchedMed = $this->matchMedicine($rawName, $medicines);
            $unitPrice = max(0, (float) ($row['unit_price'] ?? 0));
            $confidence = min(1.0, max(0.0, (float) ($row['confidence'] ?? 0.8)));

            $priceCheck = $matchedMed
                ? $this->priceIntelligenceService->evaluatePriceChange($matchedMed->id, $unitPrice)
                : null;

            $items[] = [
                'raw_name' => $rawName,
                'matched_medicine_id' => $matchedMed?->id,
                'batch_number' => (string) ($row['batch_number'] ?? ''),
                'expired_at' => (string) ($row['expired_at'] ?? Carbon::today()->addYear()->toDateString()),
                'qty' => max(1, (int) ($row['qty'] ?? 1)),
                'unit_price' => $unitPrice,
                'storage_location_id' => $matchedMed?->default_location_id ?? $fallbackLocationId,
                'confidence' => $confidence,
                'needs_review' => $confidence < 0.85 || $matchedMed === null || ($priceCheck['is_spike'] ?? false),
                'price_check' => $priceCheck,
            ];
        }

        return [
            'source' => 'gemini_vision',
            'fallback' => false,
            'overall_confidence' => (float) ($parsed['overall_confidence'] ?? 0.88),
            'supplier_id' => $matchedSupplierId,
            'supplier_guess' => $supplierGuess,
            'invoice_number' => isset($parsed['invoice_number']) ? (string) $parsed['invoice_number'] : null,
            'invoice_date' => isset($parsed['invoice_date']) ? (string) $parsed['invoice_date'] : Carbon::today()->toDateString(),
            'preview_url' => $previewUrl,
            'temp_invoice_path' => $storedPath,
            'items' => $items,
        ];
    }

    /**
     * @param  Collection<int, Medicine>  $medicines
     */
    private function matchMedicine(string $rawName, $medicines): ?Medicine
    {
        $needle = Str::lower(trim($rawName));
        if ($needle === '') {
            return null;
        }

        return $medicines->first(function (Medicine $med) use ($needle): bool {
            $name = Str::lower($med->name);
            $generic = Str::lower((string) $med->generic_name);
            $firstWord = Str::before($name, ' ');

            return str_contains($needle, $name)
                || str_contains($name, $needle)
                || ($generic !== '' && str_contains($needle, $generic))
                || (strlen($firstWord) >= 5 && str_contains($needle, $firstWord));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFallbackResponse(string $previewUrl, string $storedPath, string $message): array
    {
        return [
            'source' => 'manual_fallback',
            'fallback' => true,
            'fallback_message' => $message,
            'overall_confidence' => null,
            'supplier_id' => null,
            'supplier_guess' => null,
            'invoice_number' => null,
            'invoice_date' => Carbon::today()->toDateString(),
            'preview_url' => $previewUrl,
            'temp_invoice_path' => $storedPath,
            'items' => [],
        ];
    }
}
