# Project Task Board — PharmaWatch

## Progress Overview
- **Status Progress**: 40 / 45 Completed (88.9%)
- Total Tasks: 45
- Completed: 40
- In Progress: 0
- Blocked: 0
- Pending: 5

> **Legenda Status:** `[ ]` Pending · `[~]` In Progress · `[x]` Completed · `[!]` Blocked

---

## Wave 1 — Core MVP

### Module: Foundation & Environment Setup

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-001` | Inisialisasi proyek Laravel 13 Official React Starter Kit (`laravel/react-starter-kit`), Pest v5, & `barryvdh/laravel-dompdf` | High | - | Aplikasi boot bersih, `php artisan --version` Laravel 13, `npm run build` sukses | 2026-12-01 |
| [x] | `W1-002` | Konfigurasi `.env.example`, koneksi MySQL 8.0 strict mode, & `config/pharmawatch.php` (`NFR-003`) | High | `W1-001` | Koneksi MySQL 8.0 terverifikasi & seluruh parameter threshold/demo terbaca | 2026-12-01 |
| [x] | `W1-003` | Setup Tailwind CSS v4 `@theme` tokens (Opsi A: *Clinical Mint & Crisp Ledger*) & komponen dasar shadcn/ui (`NFR-007`, `NFR-008`) | High | `W1-001` | Theme tokens aktif, `tabular-nums` & komponen dasar (Card, Badge, Sheet, Table) siap | 2026-12-01 |

### Module: Database Schema, Enums & Rich Portfolio Seeder

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-004` | Buat PHP 8.4 Backed Enums (`UserRole`, `ExpiryTier`, `BatchStatus`, `MovementType`, `StorageZone`) | High | `W1-001` | Seluruh enum memiliki label Bahasa Indonesia & helper warna/status konsisten | 2026-12-01 |
| [x] | `W1-005` | Buat migrasi & Eloquent Models untuk tabel master (`users` + role/is_active, `suppliers`, `storage_locations`, `medicines`) sesuai `ERD.md` | High | `W1-002`, `W1-004` | `php artisan migrate` sukses dengan seluruh unique & check constraints MySQL 8.0 | 2026-12-01 |
| [x] | `W1-006` | Buat migrasi & Eloquent Models untuk tabel transaksi/ledger (`goods_receipts`, `medicine_batches`, `stock_movements`, `audit_logs`) sesuai `ERD.md` | High | `W1-005` | Composite indexes (`idx_batches_fefo`, dll.) & FK `RESTRICT` terpasang valid | 2026-12-01 |
| [x] | `W1-007` | Buat `PharmaWatchDemoSeeder` (2 akun demo, 4 PBF, 14+ rak 2D, 25+ obat, 50+ batch 4-tier, histori 6 bulan) (`FR-003`) | High | `W1-006` | `php artisan db:seed` mengisi data skenario expired, deadline retur, deadstock, & safe | 2026-12-01 |

### Module: Authentication, RBAC & Zero-Friction Demo Mode

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-008` | Konfigurasi Laravel Fortify (nonaktifkan public register & 2FA untuk MVP) & halaman Login berbahasa Indonesia (`FR-001`) | High | `W1-005`, `W1-003` | Login/logout berfungsi via session & halaman Login menampilkan opsi demo | 2026-12-01 |
| [x] | `W1-009` | Implementasi Laravel Policies & Middleware RBAC untuk `pharmacist` dan `warehouse_staff` (`FR-002`, `NFR-001`) | High | `W1-008` | `warehouse_staff` mendapat `403` saat akses fitur/endpoint khusus Apoteker | 2026-12-01 |
| [x] | `W1-010` | Implementasi `DemoSwitcherController` + `EnsureDemoModeEnabled` middleware & 1-Click Role Switcher UI (`FR-003`) | High | `W1-007`, `W1-009` | Switch `Apoteker` ↔ `Staf Gudang` instan saat `PHARMAWATCH_DEMO_MODE=true`, nonaktif saat `false` (`AC-001`) | 2026-12-01 |

### Module: Master Data (Obat, Supplier, & Lokasi Rak 2D)

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-011` | CRUD Master Obat (`MedicineController`, `MedicinePolicy`, FormRequests, & halaman React) (`FR-004`) | High | `W1-009` | Apoteker bisa tambah/edit/nonaktifkan SKU; Staf Gudang hanya bisa melihat | 2026-12-01 |
| [x] | `W1-012` | CRUD Master Supplier/PBF termasuk aturan `return_window_days` (`FR-005`) | High | `W1-009` | Apoteker bisa kelola PBF & batas hari retur; validasi `return_window_days > 0` | 2026-12-01 |
| [x] | `W1-013` | CRUD Master Lokasi Rak 2D & Zona Penyimpanan (`ambient`, `cold_chain`, `controlled`, `quarantine`) (`FR-006`) | Medium | `W1-009` | Koordinat unik `(zone, grid_row, grid_col)` & kapasitas maksimal tervalidasi | 2026-12-01 |

### Module: Smart Multi-Input Receiving, Price Spike & Hybrid AI Scan Faktur

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-014` | Implementasi `PriceIntelligenceService` & endpoint `POST /receiving/check-price` (`FR-012`) | High | `W1-006`, `W1-009` | Mengembalikan persentase perubahan harga & flag warning jika naik `> 10%` | 2026-12-01 |
| [x] | `W1-015` | Implementasi `GoodsReceiptService` (`DB::transaction`, subtotal/total, mutasi `in`, audit log, validasi duplikat faktur) (`FR-010`, `NFR-004`) | High | `W1-011`, `W1-012`, `W1-013`, `W1-014` | Multi-row faktur tersimpan atomik, `total_amount` akurat, duplikat `(supplier_id, invoice_number)` ditolak (`AC-002`) | 2026-12-01 |
| [x] | `W1-016` | Implementasi `InvoiceOcrService` (Gemini Vision API timeout 15s + 3 contoh faktur PBF bawaan + private upload streaming) (`FR-011`, `NFR-002`, `NFR-003`) | High | `W1-002`, `W1-009` | Sample demo & upload gambar mengembalikan JSON terstruktur + file privat terlindungi Policy | 2026-12-01 |
| [x] | `W1-017` | Bangun UI Smart Multi-Input Receiving + 50/50 Split-View Evidence Viewer & Live Price Spike Badge (`FR-010`, `FR-011`, `FR-012`) | High | `W1-015`, `W1-016` | Klik 1 contoh faktur mengisi baris multi-input + highlight pratinjau kiri & warning harga (`AC-003`) | 2026-12-01 |

### Module: Expiry Radar (3+1 Tier) & Deadstock Intelligence

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-018` | Implementasi `ExpiryClassificationService` (4 tier, `days_until_expiry`, `return_deadline`, `Rupiah-at-Risk`) (`FR-013`) | High | `W1-006` | Klasifikasi tepat: `<=0` expired, `1..180` critical, `181..365` warning, `>365` safe | 2026-12-01 |
| [x] | `W1-019` | Implementasi `DeadstockService` (burn rate 90 hari + pengurangan antrean batch FEFO lebih awal) (`FR-014`) | High | `W1-018` | Menghitung `projected_waste_qty` & mendeteksi zero-movement >= 30 hari (`AC-006`) | 2026-12-01 |
| [x] | `W1-020` | Bangun halaman `ExpiryRadar` dengan Segmented Proportional Bar interaktif, filter tier/bulan, & Deadstock Badge (`FR-013`, `FR-014`) | High | `W1-018`, `W1-019` | Tabel batch terkelompok rapi per SKU/batch dengan filter 1-klik dari Segmented Bar | 2026-12-01 |

### Module: Smart FEFO Dispensing

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-021` | Implementasi `FefoDispensingService` (`previewAllocation` & `dispense` dengan `lockForUpdate()`, skip expired) (`FR-015`, `NFR-004`) | High | `W1-018` | Batch expired terkunci, pengeluaran memotong `expired_at ASC` & split multi-batch akurat (`AC-004`, `AC-005`) | 2026-12-01 |
| [x] | `W1-022` | Bangun halaman `Dispensing` dengan Live FEFO Allocation Preview & riwayat pengeluaran terbaru (`FR-015`) | High | `W1-021` | Staf melihat rincian batch yang akan terpotong sebelum konfirmasi simpan | 2026-12-01 |

### Module: Command Center Dashboard & 2D Shelf Heatmap

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-023` | Implementasi `DashboardMetricsService` (4 KPI utama + agregasi Expiry Cliff 12 bulan) (`FR-007`, `FR-008`, `NFR-006`) | High | `W1-018`, `W1-019` | Query agregasi efisien bebas N+1 dan sesuai formula PRD | 2026-12-01 |
| [x] | `W1-024` | Implementasi `ShelfHeatmapService` & `ShelfInspectorController` (worst-tier rule & occupancy %) (`FR-009`) | High | `W1-013`, `W1-018` | Sel rak menampilkan status terparah & endpoint inspector mengembalikan batch terurut FEFO (`AC-007`) | 2026-12-01 |
| [x] | `W1-025` | Bangun halaman `Dashboard` Command Center (4 KPI Cards, Recharts Expiry Cliff Chart, 2D Shelf Heatmap + Bin Inspector Drawer) (`FR-007`, `FR-008`, `FR-009`) | High | `W1-023`, `W1-024`, `W1-003` | Klik bar chart memfilter radar; klik sel rak membuka Bin Inspector Drawer tanpa reload | 2026-12-01 |

### Module: Digital Stock Card & Global Audit Trail

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-026` | Bangun halaman `StockCard` (Kartu Stok Digital immutable per obat & filter per batch) (`FR-016`, `NFR-005`) | High | `W1-006`, `W1-015`, `W1-021` | Menampilkan tanggal, tipe mutasi, referensi, masuk/keluar, saldo sebelum-sesudah, & PIC | 2026-12-01 |
| [x] | `W1-027` | Bangun halaman `AuditLogs` (Global Audit Trail khusus Apoteker dengan filter aksi/petugas) (`FR-017`, `FR-002`) | Medium | `W1-009`, `W1-006` | Hanya dapat diakses `pharmacist`; menampilkan seluruh log mutasi penting (`AC-008`) | 2026-12-01 |

### Module: Wave 1 Testing, Security Audit & Verification

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W1-028` | Tulis Pest v5 Unit Tests untuk formula `ExpiryClassificationService`, `DeadstockService`, & `PriceIntelligenceService` (`NFR-009`) | High | `W1-018`, `W1-019`, `W1-014` | Semua edge-case batas hari (`0`, `1`, `180`, `181`, `365`, `366`) & burn rate lulus | 2026-12-01 |
| [x] | `W1-029` | Tulis Pest v5 Feature Tests untuk `GoodsReceipt`, `InvoiceOcr`, `FefoDispensing`, & `RbacAuthorization` (`NFR-001`, `NFR-009`) | High | `W1-017`, `W1-022`, `W1-027` | Seluruh alur mutasi, penguncian expired, dan batas `403` `warehouse_staff` lulus | 2026-12-01 |
| [x] | `W1-030` | Verifikasi penuh Wave 1: `php artisan test`, `npx tsc --noEmit`, `npm run build`, & uji alur demo 2 menit (`NFR-006`, `NFR-009`) | High | `W1-025`, `W1-026`, `W1-028`, `W1-029` | Zero test failures, zero TS errors, production build sukses | 2026-12-01 |

---

## Wave 2 — Operational Workflow & Reporting

### Module: Retur Supplier (PBF) & Nota Retur PDF

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W2-001` | Migrasi & Model `supplier_returns` + `SupplierReturnService` & `SupplierReturnPolicy` (`FR-018`) | High | `W1-030` | Validasi retur dalam *return window* & transaksi atomik `return_out` saat disetujui | 2026-12-01 |
| [x] | `W2-002` | Bangun UI Pengajuan & Approval Retur PBF serta aksi cepat dari Expiry Radar (`FR-018`) | High | `W2-001` | Staf bisa ajukan draft; hanya Apoteker yang bisa approve/reject | 2026-12-01 |
| [x] | `W2-003` | Template Blade DomPDF `nota-retur.blade.php` & endpoint `GET /returns/{return}/pdf` + Pest test (`FR-018`) | High | `W2-002` | PDF Nota Retur PBF tergenerate rapi & teruji | 2026-12-01 |

### Module: Karantina & Berita Acara Pemusnahan PDF

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W2-004` | Migrasi & Model `disposal_records` + `DisposalService` & `DisposalRecordPolicy` (`FR-019`) | High | `W1-030` | Alur `quarantine_move` -> `disposal_out` atomik dengan upload bukti foto di disk `private` | 2026-12-01 |
| [x] | `W2-005` | Bangun UI Karantina & Eksekusi Pemusnahan (input metode, saksi, & bukti foto) (`FR-019`) | High | `W2-004` | Batch expired dapat dikarantina dan dimusnahkan oleh Apoteker | 2026-12-01 |
| [x] | `W2-006` | Template Blade DomPDF `berita-acara-pemusnahan.blade.php` & endpoint `GET /disposals/{disposal}/pdf` + Pest test (`FR-019`) | High | `W2-005` | PDF Berita Acara Pemusnahan memuat daftar batch, nilai kerugian, & saksi | 2026-12-01 |

### Module: Expiry Calendar View

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W2-007` | Tambahkan tab **Kalender Kadaluarsa** bulanan pada modul Expiry Radar (`FR-020`) | Medium | `W1-020` | Kalender menampilkan jumlah batch & nominal per tanggal/bulan dengan klik filter | 2026-12-01 |

### Module: Supplier & Price Intelligence

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W2-008` | Bangun halaman Perbandingan Harga Supplier (PBF) & Grafik Histori Harga per Obat (`FR-021`) | Medium | `W1-014`, `W1-012` | Menampilkan perbandingan harga beli antar PBF & tren kenaikan harga | 2026-12-01 |

### Module: Export Laporan & Wave 2 QA

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [x] | `W2-009` | Implementasi Export CSV untuk laporan Expiry Radar & Kartu Stok (`FR-022`) | Low | `W1-020`, `W1-026` | File CSV terunduh valid dengan format UTF-8 BOM ramah Excel | 2026-12-01 |
| [x] | `W2-010` | Jalankan regression suite Pest v5 Wave 1+2, `tsc --noEmit`, & `npm run build` (`NFR-009`) | High | `W2-003`, `W2-006`, `W2-007`, `W2-008`, `W2-009` | Seluruh fitur Wave 1 & 2 lulus verifikasi tanpa regresi | 2026-12-01 |

---

## Wave 3 — Polish & Future Enhancements

### Module: Multi-Satuan, QR Batch, Opname, Digest & Multi-Cabang

| Status | ID | Task | Priority | Dependencies | Acceptance Criteria | Completed Date |
| :-: | --- | --- | --- | --- | --- | :-: |
| [ ] | `W3-001` | Konversi Multi-Satuan (*Box → Strip → Tablet*) & kalkulasi HPP satuan terkecil (`FR-023`) | Low | `W2-010` | Penerimaan dalam Box otomatis terkonversi ke satuan terkecil pada FEFO | - |
| [ ] | `W3-002` | Generate & cetak stiker QR Code per Batch + pemindaian via kamera browser (`FR-023`) | Low | `W2-010` | Scan QR langsung membuka detail batch / form FEFO | - |
| [ ] | `W3-003` | Blind Stock Opname Mode (sembunyikan stok sistem saat hitung fisik & hitung selisih) (`FR-024`) | Low | `W2-010` | Penyesuaian opname menghasilkan mutasi `adjustment` & laporan selisih Rp | - |
| [ ] | `W3-004` | Weekly Expiry Digest terjadwal via Laravel Queue & Scheduler (Email / Telegram / WA) (`FR-024`) | Low | `W2-010` | Job mingguan mengirim ringkasan batch kritis & total Rupiah-at-Risk | - |
| [ ] | `W3-005` | Multi-Cabang & Rekomendasi Transfer Stok Antar Cabang (`FR-024`) | Low | `W2-010` | Sistem mendeteksi cabang slow-moving dan menyarankan transfer ke cabang fast-moving | - |
