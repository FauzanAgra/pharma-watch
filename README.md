# PharmaWatch — Pharmacy Expiry Intelligence & Loss Prevention Platform

Platform web manajemen inventaris dan pemantauan kadaluarsa obat berbasis **multi-batch**, **FEFO (*First Expired First Out*)**, **stock ledger teraudit**, **kalkulasi Rupiah-at-Risk**, **2D Interactive Shelf Heatmap**, dan **Hybrid AI Scan Faktur**.

> **Latar Belakang Proyek:** PharmaWatch merupakan perancangan ulang (*revamp*) dari aplikasi pelacak kadaluarsa obat sederhana (November 2023, Laravel + Bootstrap) yang dulunya hanya menggantikan Excel dengan 3 warna alert pasif. Versi 2026 ini mengangkatnya menjadi sistem pencegahan kerugian finansial (*loss prevention*) dan kepatuhan operasional farmasi.

---

## Fitur Utama

1. **Command Center Dashboard**
   - 4 KPI inti: Total Nilai Aset Aktif, **Rupiah-at-Risk** (< 6 bulan & Expired), Deadline Retur PBF Terdekat, dan Prediksi Deadstock.
   - **Expiry Cliff Chart (12 Bulan)** interaktif dengan filter klik-bar.
   - **2D Interactive Shelf Heatmap** per zona (*Rak Reguler, Kulkas 2–8°C, Lemari Khusus, Karantina*) + *Bin Inspector Drawer* terurut FEFO.
2. **Smart Multi-Input Receiving + Hybrid AI Scan Faktur (*50/50 Split-View*)**
   - Input faktur multi-baris dinamis dengan pencegahan duplikat faktur per PBF.
   - **Hybrid AI OCR:** Upload foto/PDF faktur via Gemini Vision API (server-side) atau uji instan menggunakan **3 Contoh Faktur PBF Bawaan**.
   - **Live Price Spike Alert:** Peringatan otomatis jika harga beli naik >10% dibanding pembelian terakhir.
3. **Expiry Radar (3+1 Tier) & Deadstock Intelligence**
   - Klasifikasi 4 status: **Expired (`≤ 0 hr`)**, **Kritis (`< 6 bln`)**, **Waspada (`6–12 bln`)**, **Aman (`> 12 bln`)** dengan *Segmented Proportional Bar*.
   - **Deadstock Radar:** Deteksi dini obat berisiko tidak habis sebelum ED berdasarkan *burn rate* 90 hari dan antrean FEFO.
4. **Smart FEFO Dispensing & Workflow Operasional**
   - Pengeluaran obat otomatis memotong batch aktif dengan ED terdekat (`lockForUpdate()`), sedangkan batch expired terkunci otomatis.
   - *(Wave 2)* Workflow **Retur ke Supplier (PBF) + Nota Retur PDF** & **Karantina + Berita Acara Pemusnahan PDF**.
5. **Kartu Stok Digital, RBAC & Zero-Friction Demo Mode**
   - Buku besar mutasi stok *append-only* per obat/batch & Global Audit Trail khusus Apoteker.
   - **1-Click Role Switcher** (*Apoteker* ↔ *Staf Gudang*) dan data seed realistis 6 bulan untuk demo portofolio.

---

## Approved Technology Stack

| Komponen | Teknologi |
| :--- | :--- |
| **Backend** | PHP `8.4`, **Laravel 13 (`^13.0`)**, Laravel Fortify, Laravel Wayfinder |
| **Frontend** | **Inertia.js v3**, **React 19**, **TypeScript**, **Tailwind CSS v4**, **shadcn/ui**, Lucide Icons, Recharts |
| **Database** | **MySQL 8.0** (InnoDB) |
| **AI & PDF** | **Gemini Vision API** (`gemini-2.5-flash` + Hybrid Demo Fallback), `barryvdh/laravel-dompdf` (`^3.1.2`) |
| **Testing** | **Pest v5** (`pestphp/pest ^5.0`, `pest-plugin-laravel ^5.0`), Vite, ESLint/Prettier |

---

## Prasyarat Sistem

- **PHP** `>= 8.4` (dengan ekstensi `pdo_mysql`, `mbstring`, `gd`/`imagick`, `bcmath`, `xml`)
- **Composer** `>= 2.10`
- **Node.js** `>= 20.x` (disarankan `v24.x`) & **npm**
- **MySQL** `>= 8.0`

---

## Instalasi & Setup Lokal *(Berlaku Setelah Phase 3 Foundation Setup)*

1. **Clone repository & masuk ke folder proyek:**
   ```bash
   git clone <repository-url> pharma-watch
   cd pharma-watch
   ```

2. **Install dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi environment (`.env`):**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi MySQL 8.0 dan konfigurasi PharmaWatch di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pharma_watch
   DB_USERNAME=root
   DB_PASSWORD=

   PHARMAWATCH_DEMO_MODE=true
   GEMINI_API_KEY= # Opsional; jika kosong mode sample faktur tetap berjalan penuh
   ```

4. **Migrasi database & jalankan seeder portofolio:**
   ```bash
   php artisan migrate --seed
   ```
   *(Mengisi akun demo `apoteker@pharmawatch.test` dan `gudang@pharmawatch.test`, 4 PBF, 14+ rak 2D, 25+ obat, 50+ batch 4-tier, dan histori mutasi 6 bulan.)*

---

## Menjalankan Aplikasi

- **Mode Pengembangan (Server Laravel + Vite HMR + Log Pail):**
  ```bash
  composer dev
  ```
- **Build Produksi:**
  ```bash
  npm run build
  ```

---

## Menjalankan Automated Tests & Type Check

```bash
# Jalankan seluruh test Pest v5 (Unit & Feature)
php artisan test

# Verifikasi TypeScript strict
npx tsc --noEmit
```

---

## Struktur Proyek & Dokumentasi Blueprint

```text
pharma-watch/
├── AGENTS.md                 # Aturan tata kelola AI coding assistant
├── README.md                 # Panduan onboarding developer
└── docs/
    ├── PRD.md                # Product Requirements Document & formula bisnis
    ├── ERD.md                # Skema MySQL 8.0, Mermaid ERD, & Data Dictionary
    ├── TECH_SPEC.md          # Spesifikasi arsitektur, route, & service layer
    ├── DESIGN.md             # Design system Opsi A & token Tailwind CSS v4
    ├── TASKS.md              # Papan progres implementasi Wave 1–3
    └── adr/                  # Architecture Decision Records
```

- [Product Requirements Document (`docs/PRD.md`)](./docs/PRD.md)
- [Entity Relationship Document (`docs/ERD.md`)](./docs/ERD.md)
- [Technical Specification (`docs/TECH_SPEC.md`)](./docs/TECH_SPEC.md)
- [Design System (`docs/DESIGN.md`)](./docs/DESIGN.md)
- [Task Board (`docs/TASKS.md`)](./docs/TASKS.md)
- [Architecture Decision Records (`docs/adr/README.md`)](./docs/adr/README.md)

---

## Kontribusi & Panduan AI Agent

- Seluruh pengembangan kode dan pembaruan dokumen wajib mematuhi [`AGENTS.md`](./AGENTS.md) serta standar commit **Conventional Commits v1.2.0**.
- File referensi desain mentah (`docs/ref_design/`), export (`docs/stitch_export/`), prototype lokal (`docs/prototypes/`), dump SQL, dan upload lokal otomatis dikecualikan oleh `.gitignore` agar repository tetap ringan dan bersih.
