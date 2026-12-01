# Technical Specification (`TECH_SPEC.md`) — PharmaWatch

## 1. Technical Overview

**PharmaWatch** dibangun sebagai **Full-Stack Monolith Modern** menggunakan **Laravel 13** sebagai tulang punggung server (routing, autentikasi, otorisasi, validasi, transaksi database, layanan AI OCR, dan generator PDF) yang terhubung ke antarmuka **React 19 + TypeScript** melalui **Inertia.js v3** dan **Laravel Wayfinder**.

Pendekatan ini menghilangkan kebutuhan memelihara REST/GraphQL API terpisah, CORS, maupun manajemen token JWT manual, sambil tetap menghadirkan pengalaman *Single Page Application (SPA)* yang responsif, *type-safe* end-to-end, dan berestetika **Opsi A (*Clinical Mint & Crisp Ledger*)**.

---

## 2. Approved Technology Stack

| Layer | Teknologi & Versi | Peran |
| :--- | :--- | :--- |
| **Runtime** | PHP `8.4` (`>= 8.3` syarat Laravel 13; `>= 8.4` syarat Pest v5) | Bahasa sisi server |
| **Backend Framework** | **Laravel 13 (`^13.0`)** via `laravel/react-starter-kit` | Routing, Eloquent ORM, Policies, Form Requests, Transactions |
| **Authentication** | **Laravel Fortify** | Headless auth backend (login, logout, reset password; 2FA dinonaktifkan untuk simplisitas demo portofolio) |
| **Type-Safe Routing** | **Laravel Wayfinder** | Auto-generate helper TypeScript di `resources/js/actions/` & `resources/js/routes/` |
| **SPA Bridge** | **Inertia.js v3** (`@inertiajs/react`) | Mengirim props PHP terstruktur ke React tanpa REST API manual |
| **Frontend Library** | **React 19** + **TypeScript** (`strict`) | Komponen UI interaktif & manajemen state lokal |
| **Styling & UI** | **Tailwind CSS v4** (CSS-first `@theme`), **shadcn/ui** (Radix UI), **Lucide Icons** | Design system Opsi A, tabel, drawer, badge, dialog |
| **Data Visualization** | **Recharts** | Expiry Cliff Bar Chart 12 bulan & grafik histori harga |
| **Database** | **MySQL 8.0** (InnoDB, `utf8mb4_unicode_ci`) | Penyimpanan relasional ACID & `lockForUpdate()` |
| **AI OCR Service** | **Gemini Vision API** (via Laravel `Http` client, `GEMINI_MODEL=gemini-2.5-flash`) + Hybrid Fallback | Ekstraksi data faktur terstruktur (JSON) + 3 contoh faktur demo |
| **PDF Engine** | `barryvdh/laravel-dompdf` (`^3.1.2`) | Cetak Nota Retur PBF & Berita Acara Pemusnahan *(Wave 2)* |
| **Testing & Quality** | **Pest v5** (`pestphp/pest ^5.0`, `pest-plugin-laravel ^5.0`, PHPUnit 13), ESLint, Prettier, `tsc --noEmit` | Automated testing & static analysis |
| **Build Tool** | Vite + Node.js `v24` | Bundling aset React/Tailwind & HMR |

---

## 3. System Architecture

```mermaid
flowchart TD
    User["Pengguna Browser<br/>(Apoteker / Staf Gudang / Demo Visitor)"] -->|"HTTP / Inertia XHR"| Laravel["Laravel 13 Router & Middleware<br/>(Fortify Auth, RBAC Policies, Throttle)"]
    Laravel -->|"Inertia::render(Component, Props)"| React["React 19 + TypeScript + Tailwind v4<br/>(shadcn/ui, Recharts, 50/50 OCR View)"]
    React -->|"Wayfinder Actions & useForm"| Laravel

    Laravel --> Controllers["Skinny Controllers + Form Requests"]
    Controllers --> Services["Domain Service Layer (app/Services/)<br/>Expiry, FEFO, Deadstock, GoodsReceipt,<br/>PriceIntelligence, ShelfHeatmap, AuditLog"]

    Services -->|"DB::transaction + lockForUpdate"| MySQL[("MySQL 8.0<br/>InnoDB")]
    Services -->|"File Upload & Streaming"| PrivateDisk["Private Disk Storage<br/>(storage/app/private/invoices)"]
    Services -->|"HTTPS JSON (timeout 15s)"| Gemini["Gemini Vision API<br/>(gemini-2.5-flash)"]
    Services -->|"Hybrid Fallback"| Samples["Curated Demo Sample Invoices<br/>(resources/demo-invoices/)"]
    Services -->|"Wave 2 PDF"| DomPDF["barryvdh/laravel-dompdf<br/>(Nota Retur & BAP PDF)"]
```

---

## 4. Application Structure

Mengikuti konvensi resmi **Laravel 13 React Starter Kit** (`laravel/react-starter-kit`):

```text
pharma-watch/
├── app/
│   ├── Actions/Fortify/            # Pipeline & aksi autentikasi Fortify
│   ├── Enums/                      # UserRole, ExpiryTier, BatchStatus, MovementType, StorageZone, ReturnStatus, DisposalStatus
│   ├── Exceptions/                 # InsufficientActiveStockException, BatchExpiredLockedException, OcrUnavailableException
│   ├── Http/
│   │   ├── Controllers/            # Skinny controllers per modul (Dashboard, Medicine, Supplier, StorageLocation, GoodsReceipt, ExpiryRadar, Dispensing, StockCard, AuditLog, DemoSwitcher, Wave 2 Returns/Disposals)
│   │   ├── Middleware/             # HandleInertiaRequests, EnsureDemoModeEnabled, RoleMiddleware
│   │   └── Requests/               # FormRequest terdedikasi per aksi mutasi
│   ├── Models/                     # 10 Eloquent Models dengan casts Enum & relasi
│   ├── Policies/                   # RBAC Policies (MedicinePolicy, SupplierPolicy, GoodsReceiptPolicy, SupplierReturnPolicy, DisposalRecordPolicy, AuditLogPolicy)
│   └── Services/                   # Seluruh logika bisnis & formula deterministik
├── config/
│   ├── fortify.php
│   └── pharmawatch.php             # Threshold hari ED, price spike %, demo mode, Gemini config
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
│       └── PharmaWatchDemoSeeder.php
├── resources/
│   ├── demo-invoices/              # 3 aset gambar/SVG contoh faktur PBF ringan untuk Hybrid Demo
│   ├── js/
│   │   ├── actions/                # Auto-generated oleh Wayfinder (di-gitignore)
│   │   ├── routes/                 # Auto-generated oleh Wayfinder (di-gitignore)
│   │   ├── components/             # shadcn/ui + komponen domain (ShelfHeatmap, SplitOcrViewer, ExpiryBadge, FefoPreviewCard)
│   │   ├── hooks/                  # Custom hooks (useDebounce, usePriceCheck, dll.)
│   │   ├── layouts/                # AppLayout (Sidebar + Topbar + Demo Role Banner), AuthLayout
│   │   ├── pages/                  # Halaman Inertia (.tsx) per modul
│   │   └── types/                  # Interface TypeScript untuk props & model domain
│   └── views/pdf/                  # Blade template DomPDF (nota-retur.blade.php, berita-acara-pemusnahan.blade.php)
└── tests/
    ├── Feature/                    # Tes integrasi Inertia, RBAC, FEFO, Receiving, OCR, PDF
    └── Unit/                       # Tes formula ExpiryTier, Deadstock, PriceSpike
```

---

## 5. Backend Architecture

### 5.1 Prinsip Kode Backend
- **Skinny Controllers:** Controller hanya memanggil `$this->authorize(...)`, menerima `FormRequest` tervalidasi, memanggil `Service`, dan mengembalikan `Inertia::render()` atau `redirect()->with(...)` / JSON.
- **PHP 8.4 Backed Enums (`app/Enums/`):**
  - `UserRole`: `pharmacist`, `warehouse_staff`
  - `ExpiryTier`: `expired`, `critical`, `warning`, `safe`
  - `BatchStatus`: `active`, `depleted`, `quarantined`, `returned`, `disposed`
  - `MovementType`: `in`, `out_fefo`, `return_out`, `quarantine_move`, `disposal_out`, `adjustment`
  - `StorageZone`: `ambient`, `cold_chain`, `controlled`, `quarantine`
- **Service Layer (`app/Services/`):**
  1. `ExpiryClassificationService`: Menghitung `days_until_expiry`, `ExpiryTier`, `return_deadline`, dan status `return_window`.
  2. `DashboardMetricsService`: Menghitung 4 KPI (Total Aset Aktif, Rupiah-at-Risk, Deadline Retur Terdekat, Prediksi Deadstock) + data Expiry Cliff Chart 12 bulan.
  3. `ShelfHeatmapService`: Mengagregasi occupancy & *worst-tier* per `storage_location`, serta daftar batch terurut FEFO untuk Bin Inspector Drawer.
  4. `GoodsReceiptService`: Menyimpan header faktur + 1..N `medicine_batches` + mutasi `stock_movements` (`in`) + `audit_logs` secara atomik dalam `DB::transaction()`.
  5. `PriceIntelligenceService`: Membandingkan `new_price` terhadap `unit_price` pembelian terbaru sebelumnya untuk `medicine_id` terkait dan menghitung `price_change_pct`.
  6. `InvoiceOcrService`: Mengelola ekstraksi faktur via **Gemini Vision API** (mengirim gambar base64 + skema JSON terstruktur) dan mode fallback/sample dari `resources/demo-invoices/`.
  7. `DeadstockService`: Menghitung rata-rata pemakaian 90 hari (`out_fefo`), proyeksi kebutuhan hingga ED, pengurangan antrean batch lebih awal, dan `projected_waste_qty`.
  8. `FefoDispensingService`: Menyediakan `previewAllocation(medicineId, qty)` dan `dispense(medicineId, qty, user, notes)` dengan `DB::transaction()` + `lockForUpdate()`.
  9. `AuditLogService`: Helper terpusat untuk menulis baris *append-only* ke `audit_logs`.
  10. *(Wave 2)* `SupplierReturnService` & `DisposalService`: Mengelola state transition retur/karantina/pemusnahan + generate PDF via DomPDF.

---

## 6. Frontend Architecture

- **Shared Props (`HandleInertiaRequests`):** Mengirim data ringkas pada setiap request:
  - `auth.user`: `{ id, name, email, role }`
  - `demoMode`: `config('pharmawatch.demo_mode')`
  - `flash`: `{ success, error, warning }`
  - `sidebarCounts`: `{ expiredCount, criticalCount, returnDeadlineCount }` untuk badge angka kecil di sidebar.
- **Type-Safe Forms & Navigation:** Menggunakan `Link` dan `useForm` dari `@inertiajs/react` dipasangkan dengan helper yang dihasilkan **Laravel Wayfinder** (`resources/js/actions/...`).
- **Komponen Kunci Wave 1:**
  - `ShelfHeatmapGrid`: Grid 2D interaktif per tab zona (`ambient`, `cold_chain`, `controlled`, `quarantine`) + `Sheet` (shadcn/ui) untuk **Bin Inspector Drawer**.
  - `ExpiryCliffChart`: `BarChart` Recharts 12 bulan dengan warna bertingkat dan klik-bar filter.
  - `SplitOcrReceivingWorkspace`: Layout **45/55 atau 50/50 split-view**; panel kiri menampilkan pratinjau dokumen faktur dengan zoom & highlight overlay per baris; panel kanan menampilkan form multi-row dinamis + badge confidence & *Price Spike Alert*.
  - `ExpirySegmentedBar`: Batang proporsional 4 segmen (Expired / Merah / Kuning / Hijau) yang sekaligus bertindak sebagai filter cepat tabel Expiry Radar.
  - `FefoAllocationPreview`: Menampilkan rincian batch mana saja yang akan terpotong sebelum tombol *Konfirmasi Pengeluaran* ditekan.
- **Tipografi & Styling:** Tailwind CSS v4 dengan `@theme` di `resources/css/app.css` sesuai **Opsi A (*Clinical Mint & Crisp Ledger*)**, memaksa `tabular-nums` pada seluruh kolom angka, harga `Rp`, tanggal, dan batch.

---

## 7. Route & Endpoint Contract

### 7.1 Halaman Inertia (GET) & Aksi Mutasi (POST/PATCH/DELETE)
| Method & URI | Controller / Action | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET /` | Redirect ke `/dashboard` (auth) atau `/login` | Public | Entry point |
| `GET /dashboard` | `DashboardController@index` | Auth | Command Center: 4 KPI, Expiry Cliff, 2D Shelf Heatmap |
| `GET /shelves/{location}/inspector` | `ShelfInspectorController@show` | Auth | JSON detail isi batch & occupancy sel rak untuk Drawer |
| `GET /expiry-radar` | `ExpiryRadarController@index` | Auth | Daftar batch 4-tier, Segmented Bar, Deadstock badge |
| `GET /receiving` | `GoodsReceiptController@index` | Auth | Riwayat faktur penerimaan barang |
| `GET /receiving/create` | `GoodsReceiptController@create` | Auth | Halaman Smart Multi-Input + AI Scan Split-View |
| `POST /receiving` | `GoodsReceiptController@store` | Auth | Simpan faktur multi-row atomik |
| `POST /receiving/ocr-scan` | `InvoiceOcrController@scan` | Auth (`throttle:10,1`) | Ekstraksi faktur via Gemini Vision atau Sample Demo |
| `POST /receiving/check-price` | `GoodsReceiptController@checkPrice` | Auth | JSON cek kenaikan harga >10% vs pembelian terakhir |
| `GET /receiving/{receipt}/invoice` | `GoodsReceiptController@streamInvoice` | Auth | Streaming aman file faktur dari disk `private` |
| `GET /dispensing` | `DispensingController@index` | Auth | Form Pengeluaran FEFO + riwayat pengeluaran terbaru |
| `POST /dispensing/preview-fefo` | `DispensingController@preview` | Auth | JSON simulasi alokasi batch FEFO |
| `POST /dispensing` | `DispensingController@store` | Auth | Eksekusi pengeluaran obat FEFO atomik |
| `GET /stock-card` | `StockCardController@index` | Auth | Kartu Stok Digital per obat & per batch |
| `GET /medicines`, `POST/PATCH` | `MedicineController` | Auth (tulis: `pharmacist`) | Manajemen Master Obat |
| `GET /suppliers`, `POST/PATCH` | `SupplierController` | Auth (tulis: `pharmacist`) | Manajemen Master Supplier & `return_window_days` |
| `GET /storage-locations`, `POST/PATCH` | `StorageLocationController` | Auth (tulis: `pharmacist`) | Manajemen Master Rak 2D |
| `GET /audit-logs` | `AuditLogController@index` | `pharmacist` | Global Audit Trail |
| `POST /demo/switch-role` | `DemoSwitcherController@switch` | Demo Mode (`EnsureDemoModeEnabled`) | 1-Click switch sesi `pharmacist` ↔ `warehouse_staff` |
| *(W2)* `/returns/*` | `SupplierReturnController` | Ajukan: Auth; Approve/PDF: `pharmacist` | Workflow Retur PBF & `GET /returns/{return}/pdf` |
| *(W2)* `/disposals/*` | `DisposalRecordController` | Karantina: Auth; Approve/PDF: `pharmacist` | Karantina, Pemusnahan & `GET /disposals/{disposal}/pdf` |

### 7.2 Kontrak JSON `InvoiceOcrService` (Gemini Vision & Fallback)
Request ke endpoint `generativelanguage.googleapis.com/v1beta/models/{model}:generateContent` mengirim prompt terstruktur + `responseMimeType: "application/json"` dan menghasilkan skema konsisten:
```json
{
  "source": "gemini_vision",
  "overall_confidence": 0.92,
  "invoice_number": "KF-INV-2026-8841",
  "invoice_date": "2026-11-28",
  "supplier_guess": "PT Kimia Farma Trading & Distribution",
  "items": [
    {
      "raw_name": "Amoxicillin Trihydrate 500mg Box 10 Strip",
      "matched_medicine_id": 2,
      "batch_number": "AMX-2611A",
      "expired_at": "2028-05-31",
      "qty": 30,
      "unit_price": 45000,
      "confidence": 0.96,
      "needs_review": false
    }
  ]
}
```
Jika `sample_id` dikirim (atau `GEMINI_API_KEY` kosong / request gagal saat mode demo), service mengembalikan payload terkurasi dari 3 sampel faktur PBF bawaan (`sample_kimia_farma`, `sample_enseval`, `sample_bina_san_prima`) lengkap dengan bounding-box highlight untuk *50/50 Split-View*.

---

## 8. Authentication & Authorization

- **Autentikasi:** Laravel Fortify berbasis session cookie (`web` guard) + proteksi CSRF bawaan Inertia. Pada Wave 1, fitur registrasi publik dan 2FA dinonaktifkan di `config/fortify.php` agar sesuai lingkungan operasional apotek internal dan demo portofolio.
- **Otorisasi (RBAC):** Menggunakan `UserRole` enum dan Laravel `Policy` terdaftar untuk setiap resource. Pembatasan role dijalankan di **Middleware** maupun **Policy** (bukan hanya menyembunyikan tombol di React).
- **Keamanan Demo Mode:** Endpoint `POST /demo/switch-role` hanya aktif jika `config('pharmawatch.demo_mode') === true` (diambil dari `PHARMAWATCH_DEMO_MODE`). Di lingkungan produksi non-demo, `PHARMAWATCH_DEMO_MODE=false` akan menonaktifkan route tersebut sepenuhnya (`404`/`403`).

---

## 9. Database Strategy

- **Strict Mode MySQL 8.0:** `strict => true` di `config/database.php`.
- **Rich Demo Seeder (`PharmaWatchDemoSeeder`):** Dijalankan melalui `php artisan db:seed` untuk mengisi:
  - 2 akun demo: `apoteker@pharmawatch.test` (`pharmacist`) dan `gudang@pharmawatch.test` (`warehouse_staff`).
  - 4 PBF realistis Indonesia (*Kimia Farma TD*, *Enseval Putera Megatrading*, *Bina San Prima*, *Anugrah Argon Medica*) dengan `return_window_days` bervariasi (`90`, `120`, `60`, `90`).
  - 14+ lokasi rak 2D tersebar di 4 zona (`ambient`, `cold_chain`, `controlled`, `quarantine`).
  - 25+ SKU obat realistis Indonesia (*Paracetamol, Amoxicillin, Insulin Glargine, Metformin, Omeprazole, Diazepam, Salbutamol*, dll.).
  - 50+ batch yang mencakup seluruh skenario: `expired` (terkunci), `critical` (termasuk 3 batch yang deadline returnya tinggal 7–18 hari), `warning` (termasuk skenario *deadstock* akibat pergerakan lambat), dan `safe`.
  - Riwayat `stock_movements` (`in` dan `out_fefo`) selama **6 bulan ke belakang** agar Deadstock Radar dan grafik langsung hidup.

---

## 10. Validation Strategy

Seluruh input pengguna wajib melewati `FormRequest` khusus:
- `StoreGoodsReceiptRequest`: Memvalidasi `supplier_id` (exists & active), `invoice_number` unik per `supplier_id`, `invoice_date` (`<= today`), array `items` (`min:1`), serta tiap baris `items.*.medicine_id`, `items.*.batch_number`, `items.*.expired_at` (`date`), `items.*.qty` (`integer|min:1`), `items.*.unit_price` (`numeric|min:0`), `items.*.storage_location_id` (`exists`).
- `ScanInvoiceRequest`: Memvalidasi salah satu dari `sample_id` (string whitelist) atau `invoice_file` (`file|mimes:jpg,jpeg,png,webp,pdf|max:5120`).
- `StoreDispensingRequest`: Memvalidasi `medicine_id` (exists & active) dan `quantity` (`integer|min:1`).

---

## 11. Error Handling

- **Validasi Form:** Otomatis dikembalikan sebagai Inertia `errors` bag dan dirender inline pada field terkait.
- **Domain Exceptions:**
  - `InsufficientActiveStockException` → HTTP `422` dengan pesan Bahasa Indonesia jelas (menyebutkan sisa stok layak pakai vs stok yang terblokir karena expired).
  - `BatchExpiredLockedException` → HTTP `422` menolak pengeluaran/retur pada batch yang tidak valid statusnya.
  - `OcrUnavailableException` → Mengembalikan respons terstruktur agar UI tetap bisa menawarkan input manual atau memilih contoh faktur demo tanpa crash.

---

## 12. Logging & Monitoring

- **Operational Logging:** Menggunakan channel `stack` / `daily` Laravel untuk mencatat error eksternal (misal kegagalan timeout Gemini API) tanpa mencatat payload rahasia atau token API.
- **Business Audit Logging:** Seluruh mutasi penting dicatat ke tabel `audit_logs` melalui `AuditLogService` (login demo switch, penerimaan faktur, pengeluaran FEFO, perubahan master data, approval retur/pemusnahan).

---

## 13. Queue & Background Processing

- Pada **Wave 1–2**, proses penerimaan, FEFO, dan PDF berjalan secara **sinkron** agar umpan balik UI langsung instan, dengan timeout HTTP eksternal Gemini API dibatasi `15 detik`.
- Driver queue `database` tetap disiapkan di `.env.example` untuk kebutuhan **Wave 3** (pengiriman *Weekly Expiry Digest* terjadwal via Laravel Scheduler).

---

## 14. File Storage

- **Disk `private` (`storage/app/private/`):** Menyimpan foto/PDF faktur yang diunggah pengguna (`invoices/`) dan foto bukti pemusnahan (`disposals/`).
- **Kontrol Akses:** Tidak ada symlink publik untuk file faktur. Tampilan pratinjau di *Split-View* diakses melalui route controller terotorisasi (`Storage::disk('private')->response(...)`).
- **Aset Contoh Demo:** 3 file faktur contoh bawaan disimpan di `resources/demo-invoices/` (ringan, berformat SVG/PNG terkompresi) sehingga ikut ter-versioning secara bersih.

---

## 15. Security Architecture

1. **Proteksi RBAC Berlapis:** Middleware route + Laravel Policy di setiap controller.
2. **Proteksi Mass Assignment:** Semua Model menggunakan `$fillable` eksplisit; kolom sensitif (`role`, `is_active`, `approved_by`) tidak pernah di-assign langsung dari `$request->all()`.
3. **Proteksi Upload & Rate Limiting:** Validasi MIME server-side + `throttle:10,1` pada endpoint `/receiving/ocr-scan` untuk mencegah penyalahgunaan kuota Gemini API.
4. **Isolasi Rahasia:** `GEMINI_API_KEY` hanya dibaca melalui `config('pharmawatch.gemini.api_key')` di backend.

---

## 16. Testing Strategy

Menggunakan **Pest v5** (`php artisan test`):
- **Unit Tests (`tests/Unit/`):**
  - `ExpiryClassificationServiceTest`: Menguji batas tepat `<= 0` (`expired`), `1..180` (`critical`), `181..365` (`warning`), `> 365` (`safe`), dan perhitungan `return_deadline`.
  - `DeadstockServiceTest`: Menguji burn rate 90 hari, pengurangan antrean batch FEFO lebih awal, dan kasus nol pergerakan >= 30 hari.
  - `PriceIntelligenceServiceTest`: Menguji kalkulasi `price_change_pct` dan threshold `> 10%`.
- **Feature Tests (`tests/Feature/`):**
  - `GoodsReceiptTest`: Multi-row atomik, total nominal, penolakan duplikat `(supplier_id, invoice_number)`, dan pencatatan `stock_movements` + `audit_logs`.
  - `FefoDispensingTest`: Prioritas `expired_at ASC`, split multi-batch, penguncian batch expired, dan penolakan stok tidak cukup.
  - `InvoiceOcrTest`: Mode sample demo, validasi file upload, dan fallback saat API key tidak tersedia.
  - `RbacAuthorizationTest`: `warehouse_staff` mendapat `403` pada Global Audit Log dan manajemen master/approval.
  - *(Wave 2)* `SupplierReturnPdfTest` & `DisposalPdfTest`: State transition + respons PDF valid.
- **Frontend Verification:** `npx tsc --noEmit` (zero TypeScript errors) dan `npm run build` (Vite production build sukses).

---

## 17. Deployment Architecture

- **Pengembangan Lokal:** `composer dev` (menjalankan `php artisan serve`, `vite`, dan `pail` secara paralel) terhubung ke MySQL 8.0 lokal.
- **Produksi / Live Demo Portofolio:** Aplikasi dapat di-deploy sebagai monolith standar Laravel di VPS (Nginx + PHP-FPM 8.4 + MySQL 8.0) atau PaaS (Railway / Laravel Cloud / Render) dengan `php artisan migrate --force`, `php artisan db:seed --class=PharmaWatchDemoSeeder`, dan `npm run build`.

---

## 18. Environment Configuration

Variabel tambahan di `.env.example` dan `config/pharmawatch.php`:

```env
APP_NAME=PharmaWatch
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pharma_watch
DB_USERNAME=root
DB_PASSWORD=

# PharmaWatch Domain & Demo Settings
PHARMAWATCH_DEMO_MODE=true
PHARMAWATCH_EXPIRY_CRITICAL_DAYS=180
PHARMAWATCH_EXPIRY_WARNING_DAYS=365
PHARMAWATCH_RETURN_URGENT_DAYS=30
PHARMAWATCH_PRICE_SPIKE_THRESHOLD_PCT=10

# Gemini Vision OCR (Opsional — jika kosong, mode demo sample tetap berjalan penuh)
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.5-flash
GEMINI_TIMEOUT_SECONDS=15
```

---

## 19. Technical Constraints

1. Seluruh kalkulasi nilai rupiah, klasifikasi ED, FEFO, dan proyeksi deadstock wajib dijalankan di backend (PHP Service Layer) agar menjadi *single source of truth* (frontend hanya memformat tampilan).
2. `resources/js/actions/` dan `resources/js/routes/` adalah hasil generasi **Wayfinder** sehingga tidak boleh diedit manual dan dikecualikan di `.gitignore`.
3. Pada Wave 1–2, setiap obat hanya memiliki satu satuan dasar (`base_unit`) tanpa tabel konversi multi-satuan.
