# AGENTS.md — AI Coding Governance for PharmaWatch

Dokumen ini adalah aturan tata kelola wajib bagi seluruh asisten AI (*Antigravity, Claude Code, Cursor, Copilot, Windsurf, Aider*, dll.) yang bekerja di dalam repository **PharmaWatch**.

---

## 1. Project Context

- **Produk:** **PharmaWatch** — *Pharmacy Expiry Intelligence & Loss Prevention Platform* (revamp portofolio dari sistem pelacak kadaluarsa obat berbasis Excel/Bootstrap 2023 menjadi sistem operasional berbasis *multi-batch*, *stock ledger*, *FEFO*, *Rupiah-at-Risk*, *2D Shelf Heatmap*, dan *Hybrid AI Scan Faktur*).
- **Arsitektur:** Full-Stack Monolith menggunakan **Laravel 13** + **Inertia.js v3** + **Laravel Wayfinder** + **React 19 + TypeScript** + **MySQL 8.0**.
- **Daftar Bacaan Wajib Sebelum Menulis Kode:**
  1. [`docs/PRD.md`](./docs/PRD.md) — Kebutuhan bisnis, formula deterministik, RBAC, FR/NFR, Acceptance Criteria.
  2. [`docs/ERD.md`](./docs/ERD.md) — Skema 10 tabel MySQL 8.0, relasi FK, index, dan aturan integritas data.
  3. [`docs/TECH_SPEC.md`](./docs/TECH_SPEC.md) — Kontrak route, arsitektur Service Layer, validasi, keamanan, dan strategi tes.
  4. [`docs/DESIGN.md`](./docs/DESIGN.md) — Design System **Opsi A (*Clinical Mint & Crisp Ledger*)** & token Tailwind CSS v4.
  5. [`docs/TASKS.md`](./docs/TASKS.md) — Papan tugas Wave 1–3 (*single source of truth* progres implementasi).
  6. [`docs/adr/`](./docs/adr/README.md) — Catatan keputusan arsitektur.
- **Project-Scoped Skills:** Apabila terdapat direktori `.agents/skills/*` di dalam repository, baca dan ikuti instruksi skill yang relevan sebelum mengerjakan modul terkait.

---

## 2. Tech Stack Integrity

Gunakan **hanya** stack yang telah disepakati di `docs/TECH_SPEC.md`. Dilarang mengganti framework, menaikkan versi mayor secara sepihak, atau menambah dependensi besar tanpa persetujuan eksplisit pengguna:

- **Runtime & Backend:** PHP `8.4`, **Laravel 13 (`^13.0`)** via `laravel/react-starter-kit`, **Laravel Fortify**, **Laravel Wayfinder**, **Inertia.js v3**.
- **Frontend:** **React 19**, **TypeScript** (`strict`), **Tailwind CSS v4** (CSS-first `@theme` di `resources/css/app.css` — **JANGAN** membuat `tailwind.config.js` v3), **shadcn/ui** (Radix UI), **Lucide Icons**, **Recharts**.
- **Database:** **MySQL 8.0** (InnoDB, `utf8mb4_unicode_ci`, strict mode).
- **Integrasi & PDF:** **Gemini Vision API** (server-side di `InvoiceOcrService` + fallback 3 contoh faktur demo) dan **`barryvdh/laravel-dompdf` (`^3.1.2`)**.
- **Testing:** **Pest v5** (`pestphp/pest ^5.0`, `pestphp/pest-plugin-laravel ^5.0`).

---

## 3. Database Schema Compliance

1. Patuhi [`docs/ERD.md`](./docs/ERD.md) secara ketat: dilarang mengarang tabel atau kolom di luar spesifikasi tanpa memperbarui `docs/ERD.md` terlebih dahulu setelah disetujui pengguna.
2. Semua perubahan skema wajib melalui file migrasi Laravel (`database/migrations/`).
3. Gunakan `DECIMAL(15, 2)` untuk seluruh kolom nominal rupiah (jangan gunakan `FLOAT`/`DOUBLE`).
4. Pertahankan `ON DELETE RESTRICT` pada relasi transaksi (`goods_receipts`, `medicine_batches`, `stock_movements`, `supplier_returns`, `disposal_records`). Gunakan flag `is_active` pada data master, dan **jangan pernah melakukan *hard-delete* pada batch obat expired**.
5. `stock_movements` dan `audit_logs` bersifat *append-only* (tanpa `updated_at`, tanpa endpoint edit/delete).

---

## 4. Architecture & Service Layer

### Backend (Laravel 13)
- **Skinny Controllers:** Controller hanya menangani otorisasi (`$this->authorize(...)`), menerima `FormRequest`, memanggil `Service`, dan mengembalikan `Inertia::render(...)`, redirect, atau JSON.
- **Dedicated Validation:** Gunakan `FormRequest` di `app/Http/Requests/` untuk setiap endpoint mutasi.
- **Service Layer (`app/Services/`):** Seluruh formula bisnis (`ExpiryClassificationService`, `DeadstockService`, `PriceIntelligenceService`, `GoodsReceiptService`, `InvoiceOcrService`, `FefoDispensingService`, `ShelfHeatmapService`, `DashboardMetricsService`, `SupplierReturnService`, `DisposalService`, `AuditLogService`) wajib berada di Service Layer, **bukan** di Controller atau React.
- **Atomic Transactions:** Setiap mutasi `medicine_batches.current_qty` atau `status` wajib dibungkus `DB::transaction()` dan mengunci baris dengan `->lockForUpdate()`.
- **PHP 8.4 Backed Enums (`app/Enums/`):** Gunakan enum (`UserRole`, `ExpiryTier`, `BatchStatus`, `MovementType`, `StorageZone`) untuk status dan role agar konsisten.

### Frontend (Inertia v3 + React 19 + TypeScript)
- Halaman Inertia berada di `resources/js/pages/` dan komponen reusable di `resources/js/components/`.
- Gunakan helper **Laravel Wayfinder** untuk navigasi dan form submission; **dilarang mengedit manual** file di `resources/js/actions/` atau `resources/js/routes/`.
- Terapkan `tabular-nums` pada semua angka rupiah, stok, tanggal, dan kode batch.
- Jangan menduplikasi rumus bisnis kompleks (FEFO, Deadstock, Rupiah-at-Risk) di frontend; tampilkan hasil kalkulasi server sebagai *single source of truth*.

---

## 5. Code Quality & Pedagogical Workflow

- Tulis kode yang ringkas, mudah dibaca, minim duplikasi, dengan *early return* dan penanganan error eksplisit melalui domain exception (`InsufficientActiveStockException`, `BatchExpiredLockedException`, `OcrUnavailableException`).
- **Pendekatan Belajar (*Learning-First*):** Pemilik proyek sedang bertransisi dari Laravel Blade ke **Inertia + React + TypeScript**. Setiap kali memperkenalkan pola baru di frontend (seperti `Props`, `useForm`, state array multi-input, atau pemanggilan Wayfinder), berikan penjelasan singkat yang jelas tentang alur datanya dari Controller Laravel ke komponen React.

---

## 6. Git Commit Standards (Conventional Commits v1.2.0)

- Format wajib: `<type>(<scope>): <subject>` (imperative mood, huruf kecil pada subject, tanpa titik di akhir, maksimal 72 karakter, tanpa ID tiket di subject).
- Contoh valid:
  - `feat(receiving): add multi-row goods receipt and price spike check`
  - `feat(dispensing): implement atomic fefo batch allocation`
  - `fix(ocr): handle gemini timeout with sample fallback notice`
  - `test(rbac): verify warehouse staff receives 403 on audit log`
  - `docs(tasks): mark W1-015 complete`
- **Atomic Commits:** Satu commit untuk satu tugas logis yang utuh, sertakan pembaruan status di `docs/TASKS.md` dalam commit tersebut.
- **Anti-Bloat Hygiene:** Hormati `.gitignore`. Dilarang memaksa commit ke `docs/ref_design/`, `docs/stitch_export/`, `docs/prototypes/`, file dump `.sql`, file desain berat, atau upload lokal.

---

## 7. Scope Guardrails

- Kerjakan hanya fitur yang tercantum pada Wave aktif di `docs/TASKS.md` dan `docs/PRD.md`.
- Dilarang menambahkan fitur spekulatif (misal modul POS kasir atau multi-cabang di Wave 1) atau melakukan refactor di luar cakupan tugas tanpa persetujuan pengguna.

---

## 8. Task Board Maintenance (`docs/TASKS.md`)

1. Selalu baca `docs/TASKS.md` sebelum mulai bekerja dan pastikan seluruh dependensi task sudah `[x]`.
2. Ubah status ke `[~]` saat dikerjakan dan `[x]` beserta tanggal (`YYYY-MM-DD`) setelah selesai **dan terverifikasi**.
3. Hitung ulang ringkasan `Progress Overview` (`Completed`, `Pending`, persentase) setiap kali status berubah.
4. Dilarang menandai task `[x]` tanpa bukti verifikasi (test lulus / build bersih / command output nyata).

---

## 9. Testing Requirements

- Setiap logika bisnis inti, validasi input, transaksi atomik, dan batas otorisasi RBAC wajib memiliki automated test **Pest v5** (`php artisan test`).
- Jalankan juga `npx tsc --noEmit` dan `npm run build` setelah perubahan frontend TypeScript/React.
- Dilarang menghapus atau melewati (*skip*) test yang gagal demi membuat suite terlihat hijau.

---

## 10. Security Requirements

1. **Otorisasi Berlapis:** Lindungi setiap route & aksi dengan middleware auth/role serta Laravel `Policy`.
2. **Validasi Upload & Storage Privat:** Upload faktur/bukti pemusnahan wajib divalidasi MIME (`jpg,jpeg,png,webp,pdf`) dan ukuran maks `5 MB`, disimpan di disk `private` (`storage/app/private/`), dan hanya diakses melalui route streaming terotorisasi.
3. **Rate Limiting & Rahasia:** Endpoint `/receiving/ocr-scan` wajib dibatasi `throttle:10,1`. `GEMINI_API_KEY` dan kredensial database hanya boleh berada di `.env` (server-side), tidak pernah dikirim ke Inertia props.
4. **Proteksi Demo Switcher:** Endpoint `POST /demo/switch-role` wajib dijaga middleware `EnsureDemoModeEnabled` dan nonaktif total saat `PHARMAWATCH_DEMO_MODE=false`.
