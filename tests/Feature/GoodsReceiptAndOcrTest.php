<?php

use App\Enums\BatchStatus;
use App\Enums\InputMethod;
use App\Enums\MovementType;
use App\Models\AuditLog;
use App\Models\GoodsReceipt;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('pharmacist and warehouse staff can view receiving pages and create multi-row goods receipts atomically', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();
    $supplier = Supplier::factory()->create(['code' => 'PBF-KF', 'name' => 'PT Kimia Farma Trading']);
    $location = StorageLocation::factory()->create();

    $medA = Medicine::factory()->create(['sku' => 'OBT-PCM500', 'name' => 'Paracetamol 500mg', 'default_location_id' => $location->id]);
    $medB = Medicine::factory()->create(['sku' => 'OBT-AMX500', 'name' => 'Amoxicillin 500mg', 'default_location_id' => $location->id]);

    // Seed an earlier receipt & batch from last month for medB to trigger a +20% price spike on receiving
    $earlierReceipt = GoodsReceipt::factory()->create([
        'supplier_id' => $supplier->id,
        'received_by' => $pharmacist->id,
        'receipt_number' => 'GR-'.now()->subMonth()->format('Ym').'-0001',
        'received_at' => now()->subMonth(),
        'invoice_date' => now()->subMonth()->toDateString(),
    ]);

    MedicineBatch::factory()->create([
        'medicine_id' => $medB->id,
        'goods_receipt_id' => $earlierReceipt->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'unit_price' => 15000,
    ]);

    // Both roles can open index and create pages
    $this->actingAs($staff)
        ->get(route('receiving.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('receiving/index'));

    $this->actingAs($staff)
        ->get(route('receiving.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('receiving/create')
            ->has('samples', 3)
            ->where('priceSpikeThreshold', 10),
        );

    // Live check-price endpoint detects spike for medB
    $this->actingAs($staff)
        ->postJson(route('receiving.check-price'), [
            'medicine_id' => $medB->id,
            'unit_price' => 18000,
        ])
        ->assertOk()
        ->assertJson([
            'has_previous' => true,
            'previous_unit_price' => 15000,
            'price_change_pct' => 20,
            'is_spike' => true,
        ]);

    // Warehouse staff submits multi-row receipt
    $this->actingAs($staff)
        ->post(route('receiving.store'), [
            'supplier_id' => $supplier->id,
            'invoice_number' => 'INV-2026-001',
            'invoice_date' => now()->toDateString(),
            'input_method' => InputMethod::Manual->value,
            'notes' => 'Pengiriman pagi kondisi baik',
            'items' => [
                [
                    'medicine_id' => $medA->id,
                    'batch_number' => 'PCM-26A',
                    'expired_at' => now()->addMonths(18)->toDateString(),
                    'qty' => 40,
                    'unit_price' => 9500,
                    'storage_location_id' => $location->id,
                ],
                [
                    'medicine_id' => $medB->id,
                    'batch_number' => 'AMX-26B',
                    'expired_at' => now()->addMonths(14)->toDateString(),
                    'qty' => 25,
                    'unit_price' => 18000,
                    'storage_location_id' => $location->id,
                ],
            ],
        ])
        ->assertRedirect(route('receiving.index'));

    $receipt = GoodsReceipt::query()->where('invoice_number', 'INV-2026-001')->firstOrFail();

    expect($receipt->receipt_number)->toMatch('/^GR-\d{6}-0001$/')
        ->and((float) $receipt->total_amount)->toBe(830000.0)
        ->and($receipt->received_by)->toBe($staff->id)
        ->and($receipt->batches()->count())->toBe(2);

    $batchA = MedicineBatch::query()->where('batch_number', 'PCM-26A')->firstOrFail();
    $batchB = MedicineBatch::query()->where('batch_number', 'AMX-26B')->firstOrFail();

    expect($batchA->initial_qty)->toBe(40)
        ->and($batchA->current_qty)->toBe(40)
        ->and($batchA->status)->toBe(BatchStatus::Active)
        ->and($batchA->price_change_pct)->toBeNull()
        ->and((float) $batchB->price_change_pct)->toBe(20.0);

    // Append-only IN ledger entries created for both batches
    $movements = StockMovement::query()
        ->where('reference_type', GoodsReceipt::class)
        ->where('reference_id', $receipt->id)
        ->get();

    expect($movements)->toHaveCount(2);
    expect($movements->every(fn (StockMovement $m) => $m->movement_type === MovementType::In && $m->balance_before === 0 && $m->balance_after === $m->quantity_delta))->toBeTrue();

    // Audit log recorded
    expect(AuditLog::query()
        ->where('action', 'goods_receipt.created')
        ->where('auditable_id', $receipt->id)
        ->exists())->toBeTrue();

    // Pharmacist creates second receipt -> sequence increments to 0002
    $this->actingAs($pharmacist)
        ->post(route('receiving.store'), [
            'supplier_id' => $supplier->id,
            'invoice_number' => 'INV-2026-002',
            'invoice_date' => now()->toDateString(),
            'items' => [
                [
                    'medicine_id' => $medA->id,
                    'batch_number' => 'PCM-26C',
                    'expired_at' => now()->addMonths(20)->toDateString(),
                    'qty' => 10,
                    'unit_price' => 9500,
                    'storage_location_id' => $location->id,
                ],
            ],
        ])
        ->assertRedirect(route('receiving.index'));

    $second = GoodsReceipt::query()->where('invoice_number', 'INV-2026-002')->firstOrFail();
    expect($second->receipt_number)->toMatch('/^GR-\d{6}-0002$/');
});

test('rejects duplicate invoice number for the same supplier and allows same invoice for different supplier', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $supplierA = Supplier::factory()->create();
    $supplierB = Supplier::factory()->create();
    $location = StorageLocation::factory()->create();
    $medicine = Medicine::factory()->create();

    $payload = fn (int $supplierId, string $invoiceNumber) => [
        'supplier_id' => $supplierId,
        'invoice_number' => $invoiceNumber,
        'invoice_date' => now()->toDateString(),
        'items' => [
            [
                'medicine_id' => $medicine->id,
                'batch_number' => 'B-001',
                'expired_at' => now()->addYear()->toDateString(),
                'qty' => 10,
                'unit_price' => 12000,
                'storage_location_id' => $location->id,
            ],
        ],
    ];

    $this->actingAs($pharmacist)
        ->post(route('receiving.store'), $payload($supplierA->id, 'DUP-001'))
        ->assertRedirect(route('receiving.index'));

    // Duplicate for same supplier rejected
    $this->actingAs($pharmacist)
        ->post(route('receiving.store'), $payload($supplierA->id, 'DUP-001'))
        ->assertSessionHasErrors('invoice_number');

    // Same invoice number for different supplier succeeds
    $this->actingAs($pharmacist)
        ->post(route('receiving.store'), $payload($supplierB->id, 'DUP-001'))
        ->assertRedirect(route('receiving.index'));

    // Future invoice date & empty items rejected
    $this->actingAs($pharmacist)
        ->post(route('receiving.store'), [
            'supplier_id' => $supplierA->id,
            'invoice_number' => 'FUT-001',
            'invoice_date' => now()->addDays(2)->toDateString(),
            'items' => [],
        ])
        ->assertSessionHasErrors(['invoice_date', 'items']);
});

test('hybrid ocr demo sample returns matched catalog items, price spike flags, and serves svg asset', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $location = StorageLocation::factory()->create();
    $supplier = Supplier::factory()->create(['code' => 'PBF-KF', 'name' => 'PT Kimia Farma Trading & Distribution']);

    $pcm = Medicine::factory()->create(['sku' => 'OBT-PCM500', 'default_location_id' => $location->id]);
    $amx = Medicine::factory()->create(['sku' => 'OBT-AMX500', 'default_location_id' => $location->id]);

    // Previous Amoxicillin price = 16000; sample_kimia_farma sets 19600 (+22.5% spike)
    MedicineBatch::factory()->create([
        'medicine_id' => $amx->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'unit_price' => 16000,
    ]);

    $response = $this->actingAs($pharmacist)
        ->postJson(route('receiving.ocr-scan'), [
            'sample_id' => 'sample_kimia_farma',
        ])
        ->assertOk()
        ->assertJsonPath('source', 'demo_sample')
        ->assertJsonPath('supplier_id', $supplier->id)
        ->assertJsonCount(4, 'items');

    $items = $response->json('items');
    expect($items[0]['matched_medicine_id'])->toBe($pcm->id)
        ->and($items[1]['matched_medicine_id'])->toBe($amx->id)
        ->and($items[1]['price_check']['is_spike'])->toBeTrue()
        ->and($items[1]['needs_review'])->toBeTrue();

    // Sample SVG asset streaming
    $this->actingAs($pharmacist)
        ->get(route('receiving.demo-sample-asset', ['sampleId' => 'sample_kimia_farma']))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml');

    $this->actingAs($pharmacist)
        ->get(route('receiving.demo-sample-asset', ['sampleId' => 'non_existent']))
        ->assertNotFound();
});

test('uploaded invoice falls back gracefully when gemini key is empty, streams privately, and blocks path traversal', function () {
    Storage::fake('private');
    config()->set('pharmawatch.gemini.api_key', '');

    $staff = User::factory()->warehouseStaff()->create();
    $supplier = Supplier::factory()->create();
    $location = StorageLocation::factory()->create();
    $medicine = Medicine::factory()->create();

    $file = UploadedFile::fake()->image('faktur-pbf.jpg', 600, 800);

    $scanResponse = $this->actingAs($staff)
        ->postJson(route('receiving.ocr-scan'), [
            'invoice_file' => $file,
        ])
        ->assertOk()
        ->assertJsonPath('source', 'manual_fallback')
        ->assertJsonPath('fallback', true);

    $tempPath = $scanResponse->json('temp_invoice_path');
    expect($tempPath)->toStartWith('invoices/');
    Storage::disk('private')->assertExists($tempPath);

    // Authorized user can preview temp invoice
    $this->actingAs($staff)
        ->get(route('receiving.temp-invoice', ['path' => $tempPath]))
        ->assertOk();

    // Path traversal or outside invoices/ blocked with 404
    $this->actingAs($staff)
        ->get(route('receiving.temp-invoice', ['path' => 'invoices/../../.env']))
        ->assertNotFound();

    $this->actingAs($staff)
        ->get(route('receiving.temp-invoice', ['path' => 'secrets/other.jpg']))
        ->assertNotFound();

    // Submitting receipt links temp_invoice_path and allows private streaming
    $this->actingAs($staff)
        ->post(route('receiving.store'), [
            'supplier_id' => $supplier->id,
            'invoice_number' => 'INV-UPLOAD-01',
            'invoice_date' => now()->toDateString(),
            'input_method' => InputMethod::AiOcr->value,
            'temp_invoice_path' => $tempPath,
            'items' => [
                [
                    'medicine_id' => $medicine->id,
                    'batch_number' => 'UPL-26A',
                    'expired_at' => now()->addYear()->toDateString(),
                    'qty' => 20,
                    'unit_price' => 14000,
                    'storage_location_id' => $location->id,
                ],
            ],
        ])
        ->assertRedirect(route('receiving.index'));

    $receipt = GoodsReceipt::query()->where('invoice_number', 'INV-UPLOAD-01')->firstOrFail();
    expect($receipt->invoice_image_path)->toBe($tempPath);

    $this->actingAs($staff)
        ->get(route('receiving.stream-invoice', $receipt))
        ->assertOk();
});

test('gemini vision api extracts structured items and gracefully falls back on upstream error', function () {
    Storage::fake('private');
    config()->set('pharmawatch.gemini.api_key', 'test-gemini-key');
    config()->set('pharmawatch.gemini.model', 'gemini-2.5-flash');

    $pharmacist = User::factory()->pharmacist()->create();
    $location = StorageLocation::factory()->create();
    $supplier = Supplier::factory()->create(['name' => 'PT Enseval Putera Megatrading']);
    $insulin = Medicine::factory()->create([
        'name' => 'Insulin Glargine 100 IU/mL',
        'generic_name' => 'Insulin Glargine',
        'default_location_id' => $location->id,
    ]);

    MedicineBatch::factory()->create([
        'medicine_id' => $insulin->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'unit_price' => 150000,
    ]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'supplier_guess' => 'PT Enseval Putera Megatrading',
                                'invoice_number' => 'ENS-LIVE-2026-77',
                                'invoice_date' => now()->toDateString(),
                                'overall_confidence' => 0.93,
                                'items' => [[
                                    'raw_name' => 'Insulin Glargine 100 IU/mL Pen',
                                    'batch_number' => 'INS-LIVE-01',
                                    'expired_at' => now()->addMonths(12)->toDateString(),
                                    'qty' => 15,
                                    'unit_price' => 180000,
                                    'confidence' => 0.91,
                                ]],
                            ]),
                        ]],
                    ],
                ]],
            ], 200)
            ->push(['error' => 'upstream unavailable'], 503),
    ]);

    // First call: successful Gemini Vision extraction
    $this->actingAs($pharmacist)
        ->postJson(route('receiving.ocr-scan'), [
            'invoice_file' => UploadedFile::fake()->image('enseval.png'),
        ])
        ->assertOk()
        ->assertJsonPath('source', 'gemini_vision')
        ->assertJsonPath('fallback', false)
        ->assertJsonPath('supplier_id', $supplier->id)
        ->assertJsonPath('invoice_number', 'ENS-LIVE-2026-77')
        ->assertJsonPath('items.0.matched_medicine_id', $insulin->id)
        ->assertJsonPath('items.0.price_check.is_spike', true)
        ->assertJsonPath('items.0.needs_review', true);

    // Second call: upstream 503 returns graceful fallback with preview URL
    $this->actingAs($pharmacist)
        ->postJson(route('receiving.ocr-scan'), [
            'invoice_file' => UploadedFile::fake()->image('enseval-retry.png'),
        ])
        ->assertOk()
        ->assertJsonPath('source', 'manual_fallback')
        ->assertJsonPath('fallback', true)
        ->assertJsonStructure(['preview_url', 'temp_invoice_path', 'fallback_message']);
});

test('ocr upload rejects disallowed mime types', function () {
    $pharmacist = User::factory()->pharmacist()->create();

    $this->actingAs($pharmacist)
        ->postJson(route('receiving.ocr-scan'), [
            'invoice_file' => UploadedFile::fake()->create('malicious.txt', 10, 'text/plain'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice_file');
});

test('guests cannot access receiving or ocr routes', function () {
    $this->get(route('receiving.index'))->assertRedirect(route('login'));
    $this->get(route('receiving.create'))->assertRedirect(route('login'));
    $this->postJson(route('receiving.ocr-scan'), ['sample_id' => 'sample_kimia_farma'])->assertUnauthorized();
});
