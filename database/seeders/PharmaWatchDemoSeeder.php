<?php

namespace Database\Seeders;

use App\Enums\BatchStatus;
use App\Enums\DisposalStatus;
use App\Enums\InputMethod;
use App\Enums\MovementType;
use App\Enums\ReturnStatus;
use App\Enums\StorageZone;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\DisposalRecord;
use App\Models\GoodsReceipt;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class PharmaWatchDemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // 1. Demo Users (2 Roles)
        $pharmacist = User::query()->where('email', 'apoteker@pharmawatch.test')->first();
        if (! $pharmacist) {
            $pharmacist = (new User)->forceFill([
                'name' => 'apt. Rina Kartika, S.Farm',
                'email' => 'apoteker@pharmawatch.test',
                'email_verified_at' => $now,
                'password' => Hash::make('password'),
                'role' => UserRole::Pharmacist,
                'is_active' => true,
            ]);
            $pharmacist->save();
        }

        $staff = User::query()->where('email', 'gudang@pharmawatch.test')->first();
        if (! $staff) {
            $staff = (new User)->forceFill([
                'name' => 'Budi Santoso, A.Md.Farm',
                'email' => 'gudang@pharmawatch.test',
                'email_verified_at' => $now,
                'password' => Hash::make('password'),
                'role' => UserRole::WarehouseStaff,
                'is_active' => true,
            ]);
            $staff->save();
        }

        // 2. 4 Realistic Indonesian PBF Suppliers
        $supplierRows = [
            [
                'code' => 'PBF-KF',
                'name' => 'PT Kimia Farma Trading & Distribution',
                'contact_person' => 'Hendra Wijaya',
                'phone' => '021-4208123',
                'email' => 'retur@kftd-demo.test',
                'address' => 'Jl. Budi Utomo No. 1, Jakarta Pusat',
                'return_window_days' => 120,
                'notes' => 'Retur ED wajib diajukan maksimal H-120 hari sebelum kadaluarsa disertai faktur asli.',
            ],
            [
                'code' => 'PBF-ENS',
                'name' => 'PT Enseval Putera Megatrading',
                'contact_person' => 'Siti Nurhaliza',
                'phone' => '021-46822422',
                'email' => 'cs@enseval-demo.test',
                'address' => 'Jl. Pulo Lentut No. 10, Kawasan Industri Pulogadung, Jakarta Timur',
                'return_window_days' => 90,
                'notes' => 'Produk cold chain wajib menyertakan log suhu saat pengajuan retur (maks H-90).',
            ],
            [
                'code' => 'PBF-BSP',
                'name' => 'PT Bina San Prima',
                'contact_person' => 'Agus Setiawan',
                'phone' => '022-5207732',
                'email' => 'order@bsp-demo.test',
                'address' => 'Jl. Soekarno Hatta No. 412, Bandung',
                'return_window_days' => 60,
                'notes' => 'Batas pengajuan retur H-60 hari untuk kemasan utuh tidak rusak.',
            ],
            [
                'code' => 'PBF-AAM',
                'name' => 'PT Anugrah Argon Medica',
                'contact_person' => 'Dewi Lestari',
                'phone' => '021-7454222',
                'email' => 'layanan@aam-demo.test',
                'address' => 'Titan Center Lt. 4, Bintaro Jaya, Tangerang Selatan',
                'return_window_days' => 90,
                'notes' => 'Retur dapat diproses tukar guling atau potong faktur berikutnya (maks H-90).',
            ],
        ];

        $suppliers = [];
        foreach ($supplierRows as $row) {
            $suppliers[$row['code']] = Supplier::query()->firstOrCreate(
                ['code' => $row['code']],
                [...$row, 'is_active' => true],
            );
        }

        // 3. 16 Storage Locations across 4 Zones (2D Shelf Heatmap)
        $locationRows = [
            ['code' => 'A-01', 'name' => 'Rak Reguler A1 (Analgesik)', 'zone' => StorageZone::Ambient, 'rack_group' => 'Rak A', 'grid_row' => 1, 'grid_col' => 1, 'max_capacity_units' => 320, 'temperature_range' => '15–25°C'],
            ['code' => 'A-02', 'name' => 'Rak Reguler A2 (Antibiotik)', 'zone' => StorageZone::Ambient, 'rack_group' => 'Rak A', 'grid_row' => 1, 'grid_col' => 2, 'max_capacity_units' => 300, 'temperature_range' => '15–25°C'],
            ['code' => 'A-03', 'name' => 'Rak Reguler A3 (Gastrointestinal)', 'zone' => StorageZone::Ambient, 'rack_group' => 'Rak A', 'grid_row' => 1, 'grid_col' => 3, 'max_capacity_units' => 260, 'temperature_range' => '15–25°C'],
            ['code' => 'A-04', 'name' => 'Rak Reguler A4 (Kardiovaskular)', 'zone' => StorageZone::Ambient, 'rack_group' => 'Rak A', 'grid_row' => 1, 'grid_col' => 4, 'max_capacity_units' => 280, 'temperature_range' => '15–25°C'],
            ['code' => 'B-01', 'name' => 'Rak Reguler B1 (Metabolik)', 'zone' => StorageZone::Ambient, 'rack_group' => 'Rak B', 'grid_row' => 2, 'grid_col' => 1, 'max_capacity_units' => 300, 'temperature_range' => '15–25°C'],
            ['code' => 'B-02', 'name' => 'Rak Reguler B2 (Respirasi)', 'zone' => StorageZone::Ambient, 'rack_group' => 'Rak B', 'grid_row' => 2, 'grid_col' => 2, 'max_capacity_units' => 240, 'temperature_range' => '15–25°C'],
            ['code' => 'B-03', 'name' => 'Rak Reguler B3 (Vitamin & Suplemen)', 'zone' => StorageZone::Ambient, 'rack_group' => 'Rak B', 'grid_row' => 2, 'grid_col' => 3, 'max_capacity_units' => 280, 'temperature_range' => '15–25°C'],
            ['code' => 'B-04', 'name' => 'Rak Reguler B4 (Dermatologi & Alergi)', 'zone' => StorageZone::Ambient, 'rack_group' => 'Rak B', 'grid_row' => 2, 'grid_col' => 4, 'max_capacity_units' => 240, 'temperature_range' => '15–25°C'],
            ['code' => 'CC-01', 'name' => 'Kulkas Chiller 1 (Insulin)', 'zone' => StorageZone::ColdChain, 'rack_group' => 'Kulkas 1', 'grid_row' => 1, 'grid_col' => 1, 'max_capacity_units' => 100, 'temperature_range' => '2–8°C'],
            ['code' => 'CC-02', 'name' => 'Kulkas Chiller 2 (Biologis & Vaksin)', 'zone' => StorageZone::ColdChain, 'rack_group' => 'Kulkas 1', 'grid_row' => 1, 'grid_col' => 2, 'max_capacity_units' => 80, 'temperature_range' => '2–8°C'],
            ['code' => 'CC-03', 'name' => 'Kulkas Chiller 3 (Suppositoria & Tetes)', 'zone' => StorageZone::ColdChain, 'rack_group' => 'Kulkas 1', 'grid_row' => 1, 'grid_col' => 3, 'max_capacity_units' => 90, 'temperature_range' => '2–8°C'],
            ['code' => 'CC-04', 'name' => 'Kulkas Chiller 4 (Cadangan)', 'zone' => StorageZone::ColdChain, 'rack_group' => 'Kulkas 1', 'grid_row' => 1, 'grid_col' => 4, 'max_capacity_units' => 80, 'temperature_range' => '2–8°C'],
            ['code' => 'NK-01', 'name' => 'Lemari Khusus NK-1 (Psikotropika)', 'zone' => StorageZone::Controlled, 'rack_group' => 'Lemari Khusus', 'grid_row' => 1, 'grid_col' => 1, 'max_capacity_units' => 120, 'temperature_range' => '15–25°C'],
            ['code' => 'NK-02', 'name' => 'Lemari Khusus NK-2 (Prekursor)', 'zone' => StorageZone::Controlled, 'rack_group' => 'Lemari Khusus', 'grid_row' => 1, 'grid_col' => 2, 'max_capacity_units' => 120, 'temperature_range' => '15–25°C'],
            ['code' => 'QR-01', 'name' => 'Rak Karantina 1 (Obat Expired)', 'zone' => StorageZone::Quarantine, 'rack_group' => 'Karantina', 'grid_row' => 1, 'grid_col' => 1, 'max_capacity_units' => 150, 'temperature_range' => 'Terkunci'],
            ['code' => 'QR-02', 'name' => 'Rak Karantina 2 (Persiapan Retur)', 'zone' => StorageZone::Quarantine, 'rack_group' => 'Karantina', 'grid_row' => 1, 'grid_col' => 2, 'max_capacity_units' => 150, 'temperature_range' => 'Terkunci'],
        ];

        $locations = [];
        foreach ($locationRows as $row) {
            $locations[$row['code']] = StorageLocation::query()->firstOrCreate(
                ['code' => $row['code']],
                [...$row, 'is_active' => true],
            );
        }

        // 4. 25 Realistic Indonesian Medicines (SKUs)
        $medicineRows = [
            ['sku' => 'OBT-PCM500', 'name' => 'Paracetamol 500mg', 'generic_name' => 'Paracetamol', 'category' => 'Analgesik', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 40, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-01'],
            ['sku' => 'OBT-IBU400', 'name' => 'Ibuprofen 400mg', 'generic_name' => 'Ibuprofen', 'category' => 'Analgesik', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 30, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-01'],
            ['sku' => 'OBT-MEF500', 'name' => 'Asam Mefenamat 500mg', 'generic_name' => 'Mefenamic Acid', 'category' => 'Analgesik', 'dosage_form' => 'Kaplet', 'base_unit' => 'Strip', 'min_stock_threshold' => 30, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-01'],
            ['sku' => 'OBT-AMX500', 'name' => 'Amoxicillin 500mg', 'generic_name' => 'Amoxicillin Trihydrate', 'category' => 'Antibiotik', 'dosage_form' => 'Kaplet', 'base_unit' => 'Strip', 'min_stock_threshold' => 35, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-02'],
            ['sku' => 'OBT-AZT500', 'name' => 'Azithromycin 500mg', 'generic_name' => 'Azithromycin', 'category' => 'Antibiotik', 'dosage_form' => 'Kaplet', 'base_unit' => 'Strip', 'min_stock_threshold' => 20, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-02'],
            ['sku' => 'OBT-CFX200', 'name' => 'Cefixime 200mg', 'generic_name' => 'Cefixime Trihydrate', 'category' => 'Antibiotik', 'dosage_form' => 'Kapsul', 'base_unit' => 'Strip', 'min_stock_threshold' => 20, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-02'],
            ['sku' => 'OBT-CIP500', 'name' => 'Ciprofloxacin 500mg', 'generic_name' => 'Ciprofloxacin HCl', 'category' => 'Antibiotik', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 25, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-02'],
            ['sku' => 'OBT-OMP20', 'name' => 'Omeprazole 20mg', 'generic_name' => 'Omeprazole', 'category' => 'Gastrointestinal', 'dosage_form' => 'Kapsul', 'base_unit' => 'Strip', 'min_stock_threshold' => 30, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-03'],
            ['sku' => 'OBT-LAN30', 'name' => 'Lansoprazole 30mg', 'generic_name' => 'Lansoprazole', 'category' => 'Gastrointestinal', 'dosage_form' => 'Kapsul', 'base_unit' => 'Strip', 'min_stock_threshold' => 20, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-03'],
            ['sku' => 'OBT-ANT100', 'name' => 'Antasida Doen Suspensi 60mL', 'generic_name' => 'Al(OH)3 + Mg(OH)2', 'category' => 'Gastrointestinal', 'dosage_form' => 'Sirup', 'base_unit' => 'Botol', 'min_stock_threshold' => 20, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-03'],
            ['sku' => 'OBT-AML10', 'name' => 'Amlodipine 10mg', 'generic_name' => 'Amlodipine Besylate', 'category' => 'Kardiovaskular', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 35, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-04'],
            ['sku' => 'OBT-ATV20', 'name' => 'Atorvastatin 20mg', 'generic_name' => 'Atorvastatin Calcium', 'category' => 'Kardiovaskular', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 25, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-04'],
            ['sku' => 'OBT-CND8', 'name' => 'Candesartan 8mg', 'generic_name' => 'Candesartan Cilexetil', 'category' => 'Kardiovaskular', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 25, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'A-04'],
            ['sku' => 'OBT-MET500', 'name' => 'Metformin 500mg', 'generic_name' => 'Metformin HCl', 'category' => 'Metabolik', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 45, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'B-01'],
            ['sku' => 'OBT-GLM2', 'name' => 'Glimepiride 2mg', 'generic_name' => 'Glimepiride', 'category' => 'Metabolik', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 25, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'B-01'],
            ['sku' => 'OBT-SAL2', 'name' => 'Salbutamol Nebulizer 2.5mg', 'generic_name' => 'Salbutamol Sulfate', 'category' => 'Respirasi', 'dosage_form' => 'Ampul', 'base_unit' => 'Ampul', 'min_stock_threshold' => 20, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'B-02'],
            ['sku' => 'OBT-NAC200', 'name' => 'N-Acetylcysteine 200mg', 'generic_name' => 'Acetylcysteine', 'category' => 'Respirasi', 'dosage_form' => 'Kapsul', 'base_unit' => 'Strip', 'min_stock_threshold' => 25, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'B-02'],
            ['sku' => 'OBT-VITC', 'name' => 'Vitamin C 500mg + Zinc', 'generic_name' => 'Ascorbic Acid + Zinc', 'category' => 'Suplemen', 'dosage_form' => 'Kaplet', 'base_unit' => 'Botol', 'min_stock_threshold' => 20, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'B-03'],
            ['sku' => 'OBT-VITD', 'name' => 'Vitamin D3 1000 IU', 'generic_name' => 'Cholecalciferol', 'category' => 'Suplemen', 'dosage_form' => 'Softgel', 'base_unit' => 'Botol', 'min_stock_threshold' => 15, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'B-03'],
            ['sku' => 'OBT-CET10', 'name' => 'Cetirizine 10mg', 'generic_name' => 'Cetirizine HCl', 'category' => 'Antihistamin', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 30, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'B-04'],
            ['sku' => 'OBT-HYD1', 'name' => 'Hydrocortisone Cream 2.5%', 'generic_name' => 'Hydrocortisone Acetate', 'category' => 'Dermatologi', 'dosage_form' => 'Salep', 'base_unit' => 'Tube', 'min_stock_threshold' => 15, 'storage_requirement' => StorageZone::Ambient, 'loc' => 'B-04'],
            ['sku' => 'OBT-INS100', 'name' => 'Insulin Glargine 100 IU/mL', 'generic_name' => 'Insulin Glargine', 'category' => 'Cold Chain', 'dosage_form' => 'Injeksi', 'base_unit' => 'Pen', 'min_stock_threshold' => 15, 'storage_requirement' => StorageZone::ColdChain, 'loc' => 'CC-01'],
            ['sku' => 'OBT-NOV100', 'name' => 'Insulin Aspart Rapid 100 IU/mL', 'generic_name' => 'Insulin Aspart', 'category' => 'Cold Chain', 'dosage_form' => 'Injeksi', 'base_unit' => 'Pen', 'min_stock_threshold' => 12, 'storage_requirement' => StorageZone::ColdChain, 'loc' => 'CC-02'],
            ['sku' => 'OBT-PRB10', 'name' => 'Probiotik Lacto-B Sachet', 'generic_name' => 'Lactobacillus', 'category' => 'Cold Chain', 'dosage_form' => 'Serbuk', 'base_unit' => 'Box', 'min_stock_threshold' => 15, 'storage_requirement' => StorageZone::ColdChain, 'loc' => 'CC-03'],
            ['sku' => 'OBT-DZP5', 'name' => 'Diazepam 5mg', 'generic_name' => 'Diazepam', 'category' => 'Psikotropika', 'dosage_form' => 'Tablet', 'base_unit' => 'Strip', 'min_stock_threshold' => 10, 'storage_requirement' => StorageZone::Controlled, 'loc' => 'NK-01'],
        ];

        $medicines = [];
        foreach ($medicineRows as $row) {
            $locCode = $row['loc'];
            unset($row['loc']);
            $medicines[$row['sku']] = Medicine::query()->firstOrCreate(
                ['sku' => $row['sku']],
                [...$row, 'default_location_id' => $locations[$locCode]->id, 'is_active' => true],
            );
        }

        // Skip transactional seeding if already seeded
        if (GoodsReceipt::query()->exists()) {
            return;
        }

        // 5. 12 Historical Goods Receipts + 54 Batches spanning Expired, Critical, Warning, Safe, Depleted, Deadstock & Return Deadlines
        $receiptDefs = [
            [
                'receipt_number' => 'GR-202606-0001', 'invoice_number' => 'KF-INV-2026-4011', 'supplier' => 'PBF-KF', 'user' => $pharmacist, 'days_ago' => 170, 'method' => InputMethod::Manual,
                'items' => [
                    ['sku' => 'OBT-PCM500', 'loc' => 'QR-01', 'batch' => 'PCM-2409E', 'exp_days' => -14, 'init' => 40, 'cur' => 24, 'price' => 8500, 'status' => BatchStatus::Quarantined, 'dispenses' => [10, 6]],
                    ['sku' => 'OBT-AMX500', 'loc' => 'A-02', 'batch' => 'AMX-2501E', 'exp_days' => -5, 'init' => 30, 'cur' => 10, 'price' => 13500, 'status' => BatchStatus::Active, 'dispenses' => [12, 8]],
                    ['sku' => 'OBT-IBU400', 'loc' => 'A-01', 'batch' => 'IBU-2504D', 'exp_days' => 45, 'init' => 60, 'cur' => 0, 'price' => 10200, 'status' => BatchStatus::Depleted, 'dispenses' => [20, 20, 20]],
                    ['sku' => 'OBT-MET500', 'loc' => 'B-01', 'batch' => 'MET-2506D', 'exp_days' => 75, 'init' => 80, 'cur' => 0, 'price' => 7400, 'status' => BatchStatus::Depleted, 'dispenses' => [30, 25, 25]],
                ],
            ],
            [
                'receipt_number' => 'GR-202607-0002', 'invoice_number' => 'ENS-INV-2026-1920', 'supplier' => 'PBF-ENS', 'user' => $staff, 'days_ago' => 145, 'method' => InputMethod::Manual,
                'items' => [
                    ['sku' => 'OBT-INS100', 'loc' => 'CC-01', 'batch' => 'INS-2603C', 'exp_days' => 102, 'init' => 30, 'cur' => 16, 'price' => 145000, 'status' => BatchStatus::Active, 'dispenses' => [6, 8]],
                    ['sku' => 'OBT-NOV100', 'loc' => 'CC-02', 'batch' => 'NOV-2511E', 'exp_days' => -8, 'init' => 15, 'cur' => 4, 'price' => 152000, 'status' => BatchStatus::Quarantined, 'dispenses' => [6, 5]],
                    ['sku' => 'OBT-PRB10', 'loc' => 'CC-03', 'batch' => 'PRB-2604A', 'exp_days' => 110, 'init' => 40, 'cur' => 28, 'price' => 62000, 'status' => BatchStatus::Active, 'dispenses' => [6, 6]],
                    ['sku' => 'OBT-AML10', 'loc' => 'A-04', 'batch' => 'AML-2508D', 'exp_days' => 95, 'init' => 50, 'cur' => 0, 'price' => 18000, 'status' => BatchStatus::Depleted, 'dispenses' => [25, 25]],
                ],
            ],
            [
                'receipt_number' => 'GR-202607-0003', 'invoice_number' => 'BSP-INV-2026-2204', 'supplier' => 'PBF-BSP', 'user' => $staff, 'days_ago' => 130, 'method' => InputMethod::Manual,
                'items' => [
                    ['sku' => 'OBT-OMP20', 'loc' => 'A-03', 'batch' => 'OMP-2602R', 'exp_days' => 72, 'init' => 60, 'cur' => 38, 'price' => 22000, 'status' => BatchStatus::Active, 'dispenses' => [12, 10]],
                    ['sku' => 'OBT-SAL2', 'loc' => 'B-02', 'batch' => 'SAL-2607D', 'exp_days' => 220, 'init' => 110, 'cur' => 98, 'price' => 32000, 'status' => BatchStatus::Active, 'dispenses' => [6, 6]],
                    ['sku' => 'OBT-HYD1', 'loc' => 'B-04', 'batch' => 'HYD-2605E', 'exp_days' => -3, 'init' => 20, 'cur' => 9, 'price' => 16500, 'status' => BatchStatus::Active, 'dispenses' => [6, 5]],
                    ['sku' => 'OBT-LAN30', 'loc' => 'A-03', 'batch' => 'LAN-2608S', 'exp_days' => 240, 'init' => 85, 'cur' => 76, 'price' => 27500, 'status' => BatchStatus::Active, 'dispenses' => [5, 4]],
                ],
            ],
            [
                'receipt_number' => 'GR-202608-0004', 'invoice_number' => 'KF-INV-2026-5122', 'supplier' => 'PBF-KF', 'user' => $staff, 'days_ago' => 110, 'method' => InputMethod::AiOcr,
                'items' => [
                    ['sku' => 'OBT-PCM500', 'loc' => 'A-01', 'batch' => 'PCM-2604A', 'exp_days' => 134, 'init' => 140, 'cur' => 82, 'price' => 9000, 'status' => BatchStatus::Active, 'dispenses' => [20, 18, 20]],
                    ['sku' => 'OBT-AMX500', 'loc' => 'A-02', 'batch' => 'AMX-2603K', 'exp_days' => 127, 'init' => 80, 'cur' => 22, 'price' => 14500, 'status' => BatchStatus::Active, 'dispenses' => [20, 18, 20]],
                    ['sku' => 'OBT-AZT500', 'loc' => 'A-02', 'batch' => 'AZT-2604D', 'exp_days' => 144, 'init' => 80, 'cur' => 68, 'price' => 38000, 'status' => BatchStatus::Active, 'dispenses' => [6, 6]],
                    ['sku' => 'OBT-DZP5', 'loc' => 'NK-01', 'batch' => 'DZP-2606N', 'exp_days' => 210, 'init' => 45, 'cur' => 34, 'price' => 24000, 'status' => BatchStatus::Active, 'dispenses' => [6, 5]],
                    ['sku' => 'OBT-MEF500', 'loc' => 'A-01', 'batch' => 'MEF-2603M', 'exp_days' => 138, 'init' => 70, 'cur' => 42, 'price' => 11500, 'status' => BatchStatus::Active, 'dispenses' => [14, 14]],
                ],
            ],
            [
                'receipt_number' => 'GR-202608-0005', 'invoice_number' => 'AAM-INV-2026-7701', 'supplier' => 'PBF-AAM', 'user' => $pharmacist, 'days_ago' => 95, 'method' => InputMethod::Manual,
                'items' => [
                    ['sku' => 'OBT-AML10', 'loc' => 'A-04', 'batch' => 'AML-2606W', 'exp_days' => 195, 'init' => 100, 'cur' => 58, 'price' => 18500, 'status' => BatchStatus::Active, 'dispenses' => [14, 14, 14]],
                    ['sku' => 'OBT-ATV20', 'loc' => 'A-04', 'batch' => 'ATV-2605C', 'exp_days' => 105, 'init' => 60, 'cur' => 34, 'price' => 46000, 'status' => BatchStatus::Active, 'dispenses' => [13, 13]],
                    ['sku' => 'OBT-CND8', 'loc' => 'A-04', 'batch' => 'CND-2609W', 'exp_days' => 260, 'init' => 95, 'cur' => 83, 'price' => 34000, 'status' => BatchStatus::Active, 'dispenses' => [6, 6]],
                    ['sku' => 'OBT-VITC', 'loc' => 'B-03', 'batch' => 'VTC-2604V', 'exp_days' => 165, 'init' => 50, 'cur' => 28, 'price' => 42000, 'status' => BatchStatus::Active, 'dispenses' => [11, 11]],
                ],
            ],
            [
                'receipt_number' => 'GR-202609-0006', 'invoice_number' => 'ENS-INV-2026-3088', 'supplier' => 'PBF-ENS', 'user' => $staff, 'days_ago' => 75, 'method' => InputMethod::DemoSample,
                'items' => [
                    ['sku' => 'OBT-CFX200', 'loc' => 'A-02', 'batch' => 'CFX-2605C', 'exp_days' => 112, 'init' => 55, 'cur' => 35, 'price' => 41000, 'status' => BatchStatus::Active, 'dispenses' => [10, 10]],
                    ['sku' => 'OBT-CIP500', 'loc' => 'A-02', 'batch' => 'CIP-2608C', 'exp_days' => 255, 'init' => 70, 'cur' => 46, 'price' => 17500, 'status' => BatchStatus::Active, 'dispenses' => [12, 12]],
                    ['sku' => 'OBT-GLM2', 'loc' => 'B-01', 'batch' => 'GLM-2603G', 'exp_days' => 155, 'init' => 65, 'cur' => 41, 'price' => 19500, 'status' => BatchStatus::Active, 'dispenses' => [12, 12]],
                    ['sku' => 'OBT-NAC200', 'loc' => 'B-02', 'batch' => 'NAC-2609N', 'exp_days' => 290, 'init' => 80, 'cur' => 56, 'price' => 28000, 'status' => BatchStatus::Active, 'dispenses' => [12, 12]],
                    ['sku' => 'OBT-CET10', 'loc' => 'B-04', 'batch' => 'CET-2607C', 'exp_days' => 230, 'init' => 90, 'cur' => 62, 'price' => 9800, 'status' => BatchStatus::Active, 'dispenses' => [14, 14]],
                ],
            ],
            [
                'receipt_number' => 'GR-202609-0007', 'invoice_number' => 'BSP-INV-2026-4119', 'supplier' => 'PBF-BSP', 'user' => $staff, 'days_ago' => 60, 'method' => InputMethod::Manual,
                'items' => [
                    ['sku' => 'OBT-ANT100', 'loc' => 'A-03', 'batch' => 'ANT-2602S', 'exp_days' => 58, 'init' => 40, 'cur' => 24, 'price' => 14500, 'status' => BatchStatus::Active, 'dispenses' => [8, 8]],
                    ['sku' => 'OBT-VITD', 'loc' => 'B-03', 'batch' => 'VTD-2610D', 'exp_days' => 315, 'init' => 60, 'cur' => 48, 'price' => 68000, 'status' => BatchStatus::Active, 'dispenses' => [6, 6]],
                    ['sku' => 'OBT-IBU400', 'loc' => 'A-01', 'batch' => 'IBU-2609I', 'exp_days' => 275, 'init' => 90, 'cur' => 64, 'price' => 10800, 'status' => BatchStatus::Active, 'dispenses' => [13, 13]],
                    ['sku' => 'OBT-HYD1', 'loc' => 'B-04', 'batch' => 'HYD-2611H', 'exp_days' => 340, 'init' => 40, 'cur' => 32, 'price' => 17000, 'status' => BatchStatus::Active, 'dispenses' => [4, 4]],
                ],
            ],
            [
                'receipt_number' => 'GR-202610-0008', 'invoice_number' => 'KF-INV-2026-6620', 'supplier' => 'PBF-KF', 'user' => $pharmacist, 'days_ago' => 45, 'method' => InputMethod::AiOcr,
                'items' => [
                    ['sku' => 'OBT-AMX500', 'loc' => 'A-02', 'batch' => 'AMX-2708C', 'exp_days' => 305, 'init' => 100, 'cur' => 78, 'price' => 16500, 'status' => BatchStatus::Active, 'dispenses' => [11, 11]],
                    ['sku' => 'OBT-MET500', 'loc' => 'B-01', 'batch' => 'MET-2704M', 'exp_days' => 330, 'init' => 120, 'cur' => 92, 'price' => 7800, 'status' => BatchStatus::Active, 'dispenses' => [14, 14]],
                    ['sku' => 'OBT-PCM500', 'loc' => 'A-01', 'batch' => 'PCM-2711B', 'exp_days' => 455, 'init' => 150, 'cur' => 130, 'price' => 9200, 'status' => BatchStatus::Active, 'dispenses' => [10, 10]],
                    ['sku' => 'OBT-MEF500', 'loc' => 'A-01', 'batch' => 'MEF-2710F', 'exp_days' => 410, 'init' => 80, 'cur' => 72, 'price' => 12000, 'status' => BatchStatus::Active, 'dispenses' => [8]],
                ],
            ],
            [
                'receipt_number' => 'GR-202610-0009', 'invoice_number' => 'AAM-INV-2026-8904', 'supplier' => 'PBF-AAM', 'user' => $staff, 'days_ago' => 32, 'method' => InputMethod::Manual,
                'items' => [
                    ['sku' => 'OBT-AML10', 'loc' => 'A-04', 'batch' => 'AML-2802G', 'exp_days' => 520, 'init' => 120, 'cur' => 112, 'price' => 18800, 'status' => BatchStatus::Active, 'dispenses' => [8]],
                    ['sku' => 'OBT-ATV20', 'loc' => 'A-04', 'batch' => 'ATV-2804K', 'exp_days' => 490, 'init' => 70, 'cur' => 64, 'price' => 52800, 'status' => BatchStatus::Active, 'dispenses' => [6]],
                    ['sku' => 'OBT-CND8', 'loc' => 'A-04', 'batch' => 'CND-2801B', 'exp_days' => 465, 'init' => 80, 'cur' => 74, 'price' => 34500, 'status' => BatchStatus::Active, 'dispenses' => [6]],
                    ['sku' => 'OBT-VITC', 'loc' => 'B-03', 'batch' => 'VTC-2805S', 'exp_days' => 540, 'init' => 80, 'cur' => 70, 'price' => 43000, 'status' => BatchStatus::Active, 'dispenses' => [10]],
                ],
            ],
            [
                'receipt_number' => 'GR-202611-0010', 'invoice_number' => 'ENS-INV-2026-5501', 'supplier' => 'PBF-ENS', 'user' => $staff, 'days_ago' => 20, 'method' => InputMethod::AiOcr,
                'items' => [
                    ['sku' => 'OBT-INS100', 'loc' => 'CC-01', 'batch' => 'INS-2802F', 'exp_days' => 495, 'init' => 40, 'cur' => 36, 'price' => 165000, 'status' => BatchStatus::Active, 'dispenses' => [4]],
                    ['sku' => 'OBT-NOV100', 'loc' => 'CC-02', 'batch' => 'NOV-2706C', 'exp_days' => 295, 'init' => 30, 'cur' => 26, 'price' => 156000, 'status' => BatchStatus::Active, 'dispenses' => [4]],
                    ['sku' => 'OBT-PRB10', 'loc' => 'CC-03', 'batch' => 'PRB-2803P', 'exp_days' => 440, 'init' => 50, 'cur' => 46, 'price' => 64000, 'status' => BatchStatus::Active, 'dispenses' => [4]],
                    ['sku' => 'OBT-CFX200', 'loc' => 'A-02', 'batch' => 'CFX-2806X', 'exp_days' => 560, 'init' => 60, 'cur' => 58, 'price' => 42000, 'status' => BatchStatus::Active, 'dispenses' => [2]],
                    ['sku' => 'OBT-CIP500', 'loc' => 'A-02', 'batch' => 'CIP-2804P', 'exp_days' => 510, 'init' => 80, 'cur' => 76, 'price' => 17800, 'status' => BatchStatus::Active, 'dispenses' => [4]],
                ],
            ],
            [
                'receipt_number' => 'GR-202611-0011', 'invoice_number' => 'BSP-INV-2026-6309', 'supplier' => 'PBF-BSP', 'user' => $pharmacist, 'days_ago' => 10, 'method' => InputMethod::Manual,
                'items' => [
                    ['sku' => 'OBT-OMP20', 'loc' => 'A-03', 'batch' => 'OMP-2801A', 'exp_days' => 425, 'init' => 90, 'cur' => 86, 'price' => 25500, 'status' => BatchStatus::Active, 'dispenses' => [4]],
                    ['sku' => 'OBT-LAN30', 'loc' => 'A-03', 'batch' => 'LAN-2805L', 'exp_days' => 535, 'init' => 60, 'cur' => 58, 'price' => 28000, 'status' => BatchStatus::Active, 'dispenses' => [2]],
                    ['sku' => 'OBT-ANT100', 'loc' => 'A-03', 'batch' => 'ANT-2802T', 'exp_days' => 430, 'init' => 50, 'cur' => 48, 'price' => 15000, 'status' => BatchStatus::Active, 'dispenses' => [2]],
                    ['sku' => 'OBT-SAL2', 'loc' => 'B-02', 'batch' => 'SAL-2807S', 'exp_days' => 575, 'init' => 50, 'cur' => 50, 'price' => 33000, 'status' => BatchStatus::Active, 'dispenses' => []],
                    ['sku' => 'OBT-NAC200', 'loc' => 'B-02', 'batch' => 'NAC-2808C', 'exp_days' => 590, 'init' => 70, 'cur' => 68, 'price' => 28500, 'status' => BatchStatus::Active, 'dispenses' => [2]],
                ],
            ],
            [
                'receipt_number' => 'GR-202611-0012', 'invoice_number' => 'KF-INV-2026-7910', 'supplier' => 'PBF-KF', 'user' => $staff, 'days_ago' => 3, 'method' => InputMethod::DemoSample,
                'items' => [
                    ['sku' => 'OBT-AMX500', 'loc' => 'A-02', 'batch' => 'AMX-2805D', 'exp_days' => 525, 'init' => 100, 'cur' => 100, 'price' => 16800, 'status' => BatchStatus::Active, 'dispenses' => []],
                    ['sku' => 'OBT-MET500', 'loc' => 'B-01', 'batch' => 'MET-2806H', 'exp_days' => 550, 'init' => 160, 'cur' => 160, 'price' => 7900, 'status' => BatchStatus::Active, 'dispenses' => []],
                    ['sku' => 'OBT-GLM2', 'loc' => 'B-01', 'batch' => 'GLM-2803M', 'exp_days' => 475, 'init' => 70, 'cur' => 70, 'price' => 20000, 'status' => BatchStatus::Active, 'dispenses' => []],
                    ['sku' => 'OBT-VITD', 'loc' => 'B-03', 'batch' => 'VTD-2809V', 'exp_days' => 610, 'init' => 50, 'cur' => 50, 'price' => 69000, 'status' => BatchStatus::Active, 'dispenses' => []],
                    ['sku' => 'OBT-CET10', 'loc' => 'B-04', 'batch' => 'CET-2807T', 'exp_days' => 580, 'init' => 100, 'cur' => 100, 'price' => 10000, 'status' => BatchStatus::Active, 'dispenses' => []],
                    ['sku' => 'OBT-DZP5', 'loc' => 'NK-01', 'batch' => 'DZP-2706N', 'exp_days' => 350, 'init' => 35, 'cur' => 35, 'price' => 24500, 'status' => BatchStatus::Active, 'dispenses' => []],
                ],
            ],
        ];

        $lastPriceByMedicine = [];
        $dispenseSeq = 1;

        foreach ($receiptDefs as $def) {
            $receivedAt = $now->copy()->subDays($def['days_ago'])->setTime(9, 30);
            $supplier = $suppliers[$def['supplier']];
            $totalAmount = 0;

            foreach ($def['items'] as $item) {
                $totalAmount += $item['init'] * $item['price'];
            }

            $receipt = GoodsReceipt::query()->create([
                'receipt_number' => $def['receipt_number'],
                'invoice_number' => $def['invoice_number'],
                'supplier_id' => $supplier->id,
                'received_by' => $def['user']->id,
                'received_at' => $receivedAt,
                'invoice_date' => $receivedAt->copy()->subDay()->toDateString(),
                'total_amount' => $totalAmount,
                'input_method' => $def['method'],
                'ocr_metadata' => $def['method'] !== InputMethod::Manual ? [
                    'source' => $def['method'] === InputMethod::AiOcr ? 'gemini_vision' : 'demo_sample',
                    'model' => 'gemini-2.5-flash',
                    'overall_confidence' => 0.95,
                    'lines_extracted' => count($def['items']),
                ] : null,
                'notes' => 'Penerimaan berkala PBF '.$supplier->name,
            ]);

            foreach ($def['items'] as $item) {
                $medicine = $medicines[$item['sku']];
                $location = $locations[$item['loc']];

                $priceChangePct = null;
                if (isset($lastPriceByMedicine[$medicine->id]) && $lastPriceByMedicine[$medicine->id] > 0) {
                    $prev = $lastPriceByMedicine[$medicine->id];
                    $priceChangePct = round((($item['price'] - $prev) / $prev) * 100, 2);
                }
                $lastPriceByMedicine[$medicine->id] = $item['price'];

                $batch = MedicineBatch::query()->create([
                    'medicine_id' => $medicine->id,
                    'goods_receipt_id' => $receipt->id,
                    'supplier_id' => $supplier->id,
                    'storage_location_id' => $location->id,
                    'batch_number' => $item['batch'],
                    'expired_at' => $now->copy()->addDays($item['exp_days'])->toDateString(),
                    'initial_qty' => $item['init'],
                    'current_qty' => $item['cur'],
                    'unit_price' => $item['price'],
                    'subtotal_amount' => $item['init'] * $item['price'],
                    'price_change_pct' => $priceChangePct,
                    'status' => $item['status'],
                ]);

                // Append-only IN ledger entry
                StockMovement::query()->create([
                    'medicine_id' => $medicine->id,
                    'medicine_batch_id' => $batch->id,
                    'movement_type' => MovementType::In,
                    'quantity_delta' => $item['init'],
                    'balance_before' => 0,
                    'balance_after' => $item['init'],
                    'unit_price_snapshot' => $item['price'],
                    'reference_type' => GoodsReceipt::class,
                    'reference_id' => $receipt->id,
                    'reference_number' => $receipt->receipt_number,
                    'performed_by' => $def['user']->id,
                    'notes' => 'Penerimaan faktur '.$receipt->invoice_number,
                    'occurred_at' => $receivedAt,
                ]);

                // Chronological FEFO OUT ledger entries (last 85 days where possible)
                $running = $item['init'];
                $dispenses = $item['dispenses'];
                $count = count($dispenses);
                foreach ($dispenses as $idx => $outQty) {
                    $before = $running;
                    $after = $running - $outQty;
                    $running = $after;

                    $spanDays = min($def['days_ago'] - 1, 80);
                    $daysAgoOut = max(1, (int) round($spanDays * (($count - $idx) / ($count + 1))));
                    $occurredAt = $now->copy()->subDays($daysAgoOut)->setTime(14, 15 + ($idx * 10));
                    if ($occurredAt->lt($receivedAt)) {
                        $occurredAt = $receivedAt->copy()->addHours($idx + 2);
                    }

                    StockMovement::query()->create([
                        'medicine_id' => $medicine->id,
                        'medicine_batch_id' => $batch->id,
                        'movement_type' => MovementType::OutFefo,
                        'quantity_delta' => -$outQty,
                        'balance_before' => $before,
                        'balance_after' => $after,
                        'unit_price_snapshot' => $item['price'],
                        'reference_type' => 'Dispensing',
                        'reference_id' => $dispenseSeq,
                        'reference_number' => sprintf('OUT-%s-%04d', $occurredAt->format('Ym'), $dispenseSeq++),
                        'performed_by' => $idx % 2 === 0 ? $staff->id : $pharmacist->id,
                        'notes' => 'Pengeluaran FEFO layanan resep harian',
                        'occurred_at' => $occurredAt,
                    ]);
                }
            }

            AuditLog::query()->create([
                'user_id' => $def['user']->id,
                'action' => 'goods_receipt.created',
                'auditable_type' => GoodsReceipt::class,
                'auditable_id' => $receipt->id,
                'description' => sprintf(
                    'Menyimpan penerimaan %s (%d batch) dari %s.',
                    $receipt->receipt_number,
                    count($def['items']),
                    $supplier->name,
                ),
                'new_values' => [
                    'receipt_number' => $receipt->receipt_number,
                    'invoice_number' => $receipt->invoice_number,
                    'total_amount' => $totalAmount,
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PharmaWatchSeeder/1.0',
                'created_at' => $receivedAt,
            ]);
        }

        // Additional chronological audit logs for FEFO, master update & expired lock
        $extraLogs = [
            [$pharmacist, 'supplier.updated', Supplier::class, $suppliers['PBF-KF']->id, 'Memperbarui aturan batas retur PBF Kimia Farma menjadi H-120 hari.', 40],
            [$staff, 'stock.dispensed_fefo', Medicine::class, $medicines['OBT-PCM500']->id, 'Mengeluarkan 20 Strip Paracetamol 500mg via alokasi FEFO otomatis.', 15],
            [$staff, 'stock.dispensed_fefo', Medicine::class, $medicines['OBT-INS100']->id, 'Mengeluarkan 8 Pen Insulin Glargine 100 IU/mL dari Kulkas CC-01.', 7],
            [$pharmacist, 'batch.expired_locked', Medicine::class, $medicines['OBT-AMX500']->id, 'Sistem mengunci batch expired (PCM-2409E, AMX-2501E, NOV-2511E, HYD-2605E) dari alokasi FEFO.', 1],
        ];

        foreach ($extraLogs as [$actor, $action, $type, $id, $desc, $daysAgo]) {
            AuditLog::query()->create([
                'user_id' => $actor->id,
                'action' => $action,
                'auditable_type' => $type,
                'auditable_id' => $id,
                'description' => $desc,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PharmaWatchSeeder/1.0',
                'created_at' => $now->copy()->subDays($daysAgo)->setTime(8, 0),
            ]);
        }

        // 6. Wave 2 Sample Data: 1 Draft Supplier Return & 1 Quarantined Disposal Record
        $eligibleReturnBatch = MedicineBatch::query()
            ->with('supplier')
            ->where('status', BatchStatus::Active->value)
            ->where('current_qty', '>=', 10)
            ->whereDate('expired_at', '>', $now->copy()->addDays(100)->toDateString())
            ->whereDate('expired_at', '<=', $now->copy()->addDays(155)->toDateString())
            ->orderBy('expired_at')
            ->first();

        if ($eligibleReturnBatch && ! SupplierReturn::query()->exists()) {
            $retQty = min(10, (int) $eligibleReturnBatch->current_qty);
            SupplierReturn::query()->create([
                'return_number' => 'RET-'.$now->format('Ym').'-0001',
                'supplier_id' => $eligibleReturnBatch->supplier_id,
                'medicine_batch_id' => $eligibleReturnBatch->id,
                'quantity' => $retQty,
                'estimated_value' => round($retQty * (float) $eligibleReturnBatch->unit_price, 2),
                'status' => ReturnStatus::Draft,
                'reason' => 'Mendekati batas return window PBF — diajukan untuk penyelamatan aset.',
                'requested_by' => $staff->id,
            ]);
        }

        $quarantinedBatch = MedicineBatch::query()
            ->where('status', BatchStatus::Quarantined->value)
            ->where('current_qty', '>', 0)
            ->first();

        if ($quarantinedBatch && ! DisposalRecord::query()->exists()) {
            $bapNumber = 'BAP-'.$now->format('Ym').'-0001';
            $disposal = DisposalRecord::query()->create([
                'disposal_number' => $bapNumber,
                'medicine_batch_id' => $quarantinedBatch->id,
                'quantity' => $quarantinedBatch->current_qty,
                'loss_value' => round($quarantinedBatch->current_qty * (float) $quarantinedBatch->unit_price, 2),
                'status' => DisposalStatus::Quarantined,
                'notes' => 'Batch expired sudah dipisahkan ke Zona Karantina menunggu jadwal pemusnahan Apoteker.',
                'quarantined_by' => $staff->id,
                'quarantined_at' => $now->copy()->subDays(2),
            ]);

            StockMovement::query()->create([
                'medicine_id' => $quarantinedBatch->medicine_id,
                'medicine_batch_id' => $quarantinedBatch->id,
                'movement_type' => MovementType::QuarantineMove,
                'quantity_delta' => 0,
                'balance_before' => $quarantinedBatch->current_qty,
                'balance_after' => $quarantinedBatch->current_qty,
                'unit_price_snapshot' => (float) $quarantinedBatch->unit_price,
                'reference_type' => DisposalRecord::class,
                'reference_id' => $disposal->id,
                'reference_number' => $bapNumber,
                'performed_by' => $staff->id,
                'notes' => 'Pemindahan ke Zona Karantina Q-01',
                'occurred_at' => $now->copy()->subDays(2),
            ]);
        }
    }
}
