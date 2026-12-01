# Entity Relationship Document (ERD) — PharmaWatch

## 1. Database Overview

Basis data **PharmaWatch** menggunakan **MySQL 8.0** dengan storage engine **InnoDB** dan charset **`utf8mb4_unicode_ci`** untuk menjamin integritas referensial ACID, dukungan transaksi atomik, serta *row-level locking* (`FOR UPDATE`).

Arsitektur tabel dibagi menjadi dua kelompok:
1. **10 Tabel Domain Inti (`PharmaWatch`):** `users`, `suppliers`, `storage_locations`, `medicines`, `goods_receipts`, `medicine_batches`, `stock_movements`, `supplier_returns`, `disposal_records`, dan `audit_logs`.
2. **Tabel Operasional Bawaan Laravel 13:** `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `password_reset_tokens` (dikelola standar oleh Laravel framework).

---

## 2. Database Design Principles

1. **Pemisahan `Master Obat (SKU)` vs `Batch Stok`:** Satu obat di `medicines` dapat memiliki banyak `medicine_batches` dengan nomor batch, tanggal kadaluarsa (`expired_at`), harga beli (`unit_price`), supplier, dan lokasi rak yang independen.
2. **Stock Ledger *Append-Only*:** Perubahan kuantitas stok di `medicine_batches.current_qty` **wajib** disertai penyisipan baris mutasi pada `stock_movements` di dalam `DB::transaction()` yang sama. Tabel `stock_movements` dan `audit_logs` bersifat *immutable* (tidak memiliki `updated_at` dan tidak boleh diubah/dihapus).
3. **Presisi Finansial:** Seluruh nominal rupiah menggunakan `DECIMAL(15, 2)` (tidak pernah `FLOAT`/`DOUBLE`) untuk mencegah galat pembulatan.
4. **Integritas Referensial Ketat (`RESTRICT`):** Foreign key transaksi menggunakan `ON DELETE RESTRICT` agar histori farmasi tidak pernah hilang akibat penghapusan data master. Data master menggunakan flag `is_active` untuk penonaktifan.
5. **Larangan *Hard-Delete* Obat Expired:** Batch yang melewati ED tidak pernah dihapus dari database; statusnya dikunci oleh aturan FEFO lalu diproses melalui `disposal_records` (`quarantined` → `disposed`).

---

## 3. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ GOODS_RECEIPTS : receives
    USERS ||--o{ STOCK_MOVEMENTS : performs
    USERS ||--o{ SUPPLIER_RETURNS : requests_or_approves
    USERS ||--o{ DISPOSAL_RECORDS : quarantines_or_approves
    USERS ||--o{ AUDIT_LOGS : triggers

    SUPPLIERS ||--o{ GOODS_RECEIPTS : supplies
    SUPPLIERS ||--o{ MEDICINE_BATCHES : originates
    SUPPLIERS ||--o{ SUPPLIER_RETURNS : receives_return

    STORAGE_LOCATIONS ||--o{ MEDICINES : default_shelf
    STORAGE_LOCATIONS ||--o{ MEDICINE_BATCHES : stores

    MEDICINES ||--o{ MEDICINE_BATCHES : has_batches
    MEDICINES ||--o{ STOCK_MOVEMENTS : tracks_ledger

    GOODS_RECEIPTS ||--o{ MEDICINE_BATCHES : creates_batches

    MEDICINE_BATCHES ||--o{ STOCK_MOVEMENTS : logs_movement
    MEDICINE_BATCHES ||--o{ SUPPLIER_RETURNS : returned_via
    MEDICINE_BATCHES ||--o{ DISPOSAL_RECORDS : disposed_via

    USERS {
        bigint id PK
        string name
        string email UK
        string role
        boolean is_active
    }

    SUPPLIERS {
        bigint id PK
        string code UK
        string name
        int return_window_days
        boolean is_active
    }

    STORAGE_LOCATIONS {
        bigint id PK
        string code UK
        string name
        string zone
        string rack_group
        tinyint grid_row
        tinyint grid_col
        int max_capacity_units
        boolean is_active
    }

    MEDICINES {
        bigint id PK
        string sku UK
        string name
        string base_unit
        int min_stock_threshold
        string storage_requirement
        bigint default_location_id FK
        boolean is_active
    }

    GOODS_RECEIPTS {
        bigint id PK
        string receipt_number UK
        string invoice_number
        bigint supplier_id FK
        bigint received_by FK
        datetime received_at
        decimal total_amount
        string input_method
    }

    MEDICINE_BATCHES {
        bigint id PK
        bigint medicine_id FK
        bigint goods_receipt_id FK
        bigint supplier_id FK
        bigint storage_location_id FK
        string batch_number
        date expired_at
        int initial_qty
        int current_qty
        decimal unit_price
        decimal price_change_pct
        string status
    }

    STOCK_MOVEMENTS {
        bigint id PK
        bigint medicine_id FK
        bigint medicine_batch_id FK
        string movement_type
        int quantity_delta
        int balance_before
        int balance_after
        bigint performed_by FK
        datetime occurred_at
    }

    SUPPLIER_RETURNS {
        bigint id PK
        string return_number UK
        bigint supplier_id FK
        bigint medicine_batch_id FK
        int quantity
        decimal estimated_value
        string status
        bigint requested_by FK
        bigint approved_by FK
    }

    DISPOSAL_RECORDS {
        bigint id PK
        string disposal_number UK
        bigint medicine_batch_id FK
        int quantity
        decimal loss_value
        string status
        bigint quarantined_by FK
        bigint approved_by FK
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string auditable_type
        bigint auditable_id
        timestamp created_at
    }
```

---

## 4. Table Specifications

| Tabel | Wave | Tujuan Utama | Kebijakan Hapus |
| :--- | :---: | :--- | :--- |
| `users` | W1 | Akun pengguna (`pharmacist`, `warehouse_staff`) | Nonaktifkan via `is_active = false` |
| `suppliers` | W1 | Master distributor/PBF dan aturan `return_window_days` | Nonaktifkan via `is_active = false` |
| `storage_locations` | W1 | Master lokasi rak 2D dan zona penyimpanan (`ambient`, `cold_chain`, `controlled`, `quarantine`) | Nonaktifkan via `is_active = false` |
| `medicines` | W1 | Katalog SKU obat & parameter stok minimum | Nonaktifkan via `is_active = false` |
| `goods_receipts` | W1 | Header dokumen faktur penerimaan barang | Immutable (koreksi via adjustment/retur) |
| `medicine_batches` | W1 | Stok riil per nomor batch, ED, harga beli, dan rak | Immutable (status berubah ke `depleted`/`returned`/`disposed`) |
| `stock_movements` | W1 | Buku besar (*ledger*) mutasi stok per batch & SKU | *Append-only* (tanpa `updated_at`) |
| `audit_logs` | W1 | Jejak audit global aktivitas pengguna & perubahan data | *Append-only* (tanpa `updated_at`) |
| `supplier_returns` | W2 | Pengajuan, approval, dan Nota Retur PBF | Status workflow (`draft` → `completed`/`rejected`) |
| `disposal_records` | W2 | Karantina dan Berita Acara Pemusnahan obat expired | Status workflow (`quarantined` → `disposed`) |

---

## 5. Data Dictionary

### 5.1 `users`
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `name` | VARCHAR(120) | No | - | Nama lengkap pengguna |
| `email` | VARCHAR(150) | No | UK | Alamat email unik untuk login |
| `email_verified_at` | TIMESTAMP | Yes | - | Waktu verifikasi email |
| `password` | VARCHAR(255) | No | - | Hash password (bcrypt/argon2) |
| `role` | ENUM('pharmacist','warehouse_staff') | No | IDX | Peran RBAC pengguna (default `warehouse_staff`) |
| `is_active` | BOOLEAN | No | - | Status aktif akun (default `true`) |
| `remember_token` | VARCHAR(100) | Yes | - | Token remember-me Laravel |
| `created_at` | TIMESTAMP | Yes | - | Waktu dibuat |
| `updated_at` | TIMESTAMP | Yes | - | Waktu diperbarui |

### 5.2 `suppliers`
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `code` | VARCHAR(32) | No | UK | Kode PBF unik (misal `PBF-KF`) |
| `name` | VARCHAR(150) | No | - | Nama perusahaan PBF |
| `contact_person` | VARCHAR(120) | Yes | - | Nama PIC sales/retur PBF |
| `phone` | VARCHAR(32) | Yes | - | Nomor telepon/WhatsApp PBF |
| `email` | VARCHAR(150) | Yes | - | Email PBF |
| `address` | TEXT | Yes | - | Alamat kantor/gudang PBF |
| `return_window_days` | SMALLINT UNSIGNED | No | - | Batas hari sebelum ED untuk pengajuan retur (default `90`) |
| `notes` | TEXT | Yes | - | Catatan syarat retur khusus |
| `is_active` | BOOLEAN | No | - | Status aktif supplier (default `true`) |
| `created_at` | TIMESTAMP | Yes | - | Waktu dibuat |
| `updated_at` | TIMESTAMP | Yes | - | Waktu diperbarui |

### 5.3 `storage_locations`
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `code` | VARCHAR(24) | No | UK | Kode sel rak (misal `A-01`, `CC-02`) |
| `name` | VARCHAR(100) | No | - | Nama deskriptif rak (misal `Rak Reguler A1`) |
| `zone` | ENUM('ambient','cold_chain','controlled','quarantine') | No | IDX | Zona penyimpanan fisik |
| `rack_group` | VARCHAR(32) | No | - | Pengelompokan baris rak di heatmap (misal `Rak A`, `Kulkas 1`) |
| `grid_row` | TINYINT UNSIGNED | No | UK* | Koordinat baris pada grid 2D zona (`>= 1`) |
| `grid_col` | TINYINT UNSIGNED | No | UK* | Koordinat kolom pada grid 2D zona (`>= 1`) |
| `max_capacity_units` | INT UNSIGNED | No | - | Kapasitas maksimal unit di sel rak (untuk occupancy %) |
| `temperature_range` | VARCHAR(32) | Yes | - | Rentang suhu standar (misal `15-25°C`, `2-8°C`) |
| `is_active` | BOOLEAN | No | - | Status aktif lokasi (default `true`) |
| `created_at` | TIMESTAMP | Yes | - | Waktu dibuat |
| `updated_at` | TIMESTAMP | Yes | - | Waktu diperbarui |

### 5.4 `medicines`
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `sku` | VARCHAR(40) | No | UK | Kode SKU internal obat (misal `OBT-PCT500`) |
| `name` | VARCHAR(180) | No | IDX | Nama dagang/produk obat |
| `generic_name` | VARCHAR(180) | Yes | - | Nama zat aktif/generik |
| `category` | VARCHAR(80) | No | IDX | Golongan/kategori (misal `Analgesik`, `Antibiotik`, `Antidiabetes`) |
| `dosage_form` | VARCHAR(60) | No | - | Bentuk sediaan (`Tablet`, `Kapsul`, `Sirup`, `Injeksi`, `Salep`) |
| `base_unit` | VARCHAR(32) | No | - | Satuan utama Wave 1 (`Strip`, `Botol`, `Tube`, `Vial`, `Box`) |
| `min_stock_threshold` | INT UNSIGNED | No | - | Ambang batas peringatan stok menipis (default `20`) |
| `storage_requirement` | ENUM('ambient','cold_chain','controlled') | No | - | Syarat penyimpanan obat |
| `default_location_id` | BIGINT UNSIGNED | Yes | FK | Lokasi rak default (`storage_locations.id`) |
| `is_active` | BOOLEAN | No | - | Status aktif SKU (default `true`) |
| `created_at` | TIMESTAMP | Yes | - | Waktu dibuat |
| `updated_at` | TIMESTAMP | Yes | - | Waktu diperbarui |

### 5.5 `goods_receipts`
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `receipt_number` | VARCHAR(40) | No | UK | Nomor dokumen internal sistem (misal `GR-202612-0001`) |
| `invoice_number` | VARCHAR(80) | No | UK* | Nomor faktur resmi dari PBF |
| `supplier_id` | BIGINT UNSIGNED | No | FK, UK* | PBF pengirim (`suppliers.id`) |
| `received_by` | BIGINT UNSIGNED | No | FK | User penginput penerimaan (`users.id`) |
| `received_at` | DATETIME | No | IDX | Tanggal & waktu barang diterima |
| `invoice_date` | DATE | No | - | Tanggal tertera pada faktur PBF |
| `total_amount` | DECIMAL(15,2) | No | - | Total nominal seluruh baris item pada faktur (Rp) |
| `input_method` | ENUM('manual','ai_ocr','demo_sample') | No | - | Metode input penerimaan |
| `invoice_image_path` | VARCHAR(255) | Yes | - | Path relatif file faktur di disk `private` |
| `ocr_metadata` | JSON | Yes | - | Hasil mentah, skor confidence, & metadata OCR Gemini |
| `notes` | TEXT | Yes | - | Catatan penerimaan tambahan |
| `created_at` | TIMESTAMP | Yes | - | Waktu dibuat |
| `updated_at` | TIMESTAMP | Yes | - | Waktu diperbarui |

### 5.6 `medicine_batches`
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `medicine_id` | BIGINT UNSIGNED | No | FK, IDX | Relasi ke SKU obat (`medicines.id`) |
| `goods_receipt_id` | BIGINT UNSIGNED | No | FK | Relasi ke faktur asal (`goods_receipts.id`) |
| `supplier_id` | BIGINT UNSIGNED | No | FK, IDX | Denormalisasi PBF asal (`suppliers.id`) untuk performa query retur |
| `storage_location_id` | BIGINT UNSIGNED | No | FK, IDX | Lokasi rak penyimpanan batch (`storage_locations.id`) |
| `batch_number` | VARCHAR(64) | No | IDX | Nomor batch/lot pabrikan |
| `expired_at` | DATE | No | IDX | Tanggal kadaluarsa resmi batch |
| `initial_qty` | INT UNSIGNED | No | - | Kuantitas awal saat diterima |
| `current_qty` | INT UNSIGNED | No | - | Sisa kuantitas aktual saat ini |
| `unit_price` | DECIMAL(15,2) | No | - | Harga beli satuan per `base_unit` (Rp) |
| `subtotal_amount` | DECIMAL(15,2) | No | - | Nilai awal baris (`initial_qty * unit_price`) |
| `price_change_pct` | DECIMAL(7,2) | Yes | - | Persentase perubahan harga vs pembelian sebelumnya |
| `status` | ENUM('active','depleted','quarantined','returned','disposed') | No | IDX | Status siklus hidup batch (default `active`) |
| `created_at` | TIMESTAMP | Yes | - | Waktu dibuat |
| `updated_at` | TIMESTAMP | Yes | - | Waktu diperbarui |

### 5.7 `stock_movements`
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `medicine_id` | BIGINT UNSIGNED | No | FK, IDX | Relasi ke SKU obat (`medicines.id`) |
| `medicine_batch_id` | BIGINT UNSIGNED | No | FK, IDX | Relasi ke batch terkait (`medicine_batches.id`) |
| `movement_type` | ENUM('in','out_fefo','return_out','quarantine_move','disposal_out','adjustment') | No | IDX | Jenis mutasi stok |
| `quantity_delta` | INT | No | - | Perubahan stok (positif untuk masuk, negatif untuk keluar) |
| `balance_before` | INT UNSIGNED | No | - | Saldo `current_qty` batch sebelum mutasi |
| `balance_after` | INT UNSIGNED | No | - | Saldo `current_qty` batch sesudah mutasi |
| `unit_price_snapshot` | DECIMAL(15,2) | No | - | Snapshot harga satuan saat mutasi terjadi |
| `reference_type` | VARCHAR(64) | Yes | - | Nama kelas/tipe dokumen referensi |
| `reference_id` | BIGINT UNSIGNED | Yes | - | ID dokumen referensi |
| `reference_number` | VARCHAR(64) | Yes | - | Nomor dokumen human-readable (misal `GR-202612-0001`, `OUT-202612-0012`) |
| `performed_by` | BIGINT UNSIGNED | No | FK | User pelaku mutasi (`users.id`) |
| `notes` | VARCHAR(255) | Yes | - | Keterangan singkat mutasi |
| `occurred_at` | DATETIME | No | IDX | Waktu kejadian transaksi |
| `created_at` | TIMESTAMP | No | - | Waktu baris ledger dicatat (immutable, tanpa `updated_at`) |

### 5.8 `supplier_returns` *(Wave 2)*
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `return_number` | VARCHAR(40) | No | UK | Nomor dokumen Nota Retur (misal `RET-202612-0001`) |
| `supplier_id` | BIGINT UNSIGNED | No | FK | PBF tujuan retur (`suppliers.id`) |
| `medicine_batch_id` | BIGINT UNSIGNED | No | FK | Batch yang diretur (`medicine_batches.id`) |
| `quantity` | INT UNSIGNED | No | - | Jumlah unit diretur |
| `estimated_value` | DECIMAL(15,2) | No | - | Nilai rupiah yang diselamatkan (`quantity * unit_price`) |
| `status` | ENUM('draft','approved','submitted','completed','rejected') | No | IDX | Status alur retur |
| `reason` | TEXT | No | - | Alasan retur (misal `Mendekati ED dalam return window PBF`) |
| `requested_by` | BIGINT UNSIGNED | No | FK | User pengaju retur (`users.id`) |
| `approved_by` | BIGINT UNSIGNED | Yes | FK | Apoteker yang menyetujui (`users.id`) |
| `approved_at` | DATETIME | Yes | - | Waktu approval |
| `returned_at` | DATETIME | Yes | - | Waktu barang diserahkan ke PBF |
| `created_at` | TIMESTAMP | Yes | - | Waktu dibuat |
| `updated_at` | TIMESTAMP | Yes | - | Waktu diperbarui |

### 5.9 `disposal_records` *(Wave 2)*
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `disposal_number` | VARCHAR(40) | No | UK | Nomor Berita Acara Pemusnahan (misal `BAP-202612-0001`) |
| `medicine_batch_id` | BIGINT UNSIGNED | No | FK | Batch expired yang dikarantina/dimusnahkan (`medicine_batches.id`) |
| `quantity` | INT UNSIGNED | No | - | Jumlah unit dimusnahkan |
| `loss_value` | DECIMAL(15,2) | No | - | Nilai kerugian finansial (`quantity * unit_price`) |
| `status` | ENUM('quarantined','disposed') | No | IDX | Status karantina/pemusnahan |
| `disposal_method` | VARCHAR(120) | Yes | - | Metode pemusnahan (misal `Insinerasi Pihak Ketiga`) |
| `witness_name` | VARCHAR(120) | Yes | - | Nama saksi pemusnahan |
| `witness_role` | VARCHAR(80) | Yes | - | Jabatan/instansi saksi |
| `evidence_photo_path` | VARCHAR(255) | Yes | - | Path foto bukti di disk `private` |
| `notes` | TEXT | Yes | - | Catatan berita acara |
| `quarantined_by` | BIGINT UNSIGNED | No | FK | User yang memindahkan ke karantina (`users.id`) |
| `approved_by` | BIGINT UNSIGNED | Yes | FK | Apoteker yang menyetujui pemusnahan (`users.id`) |
| `quarantined_at` | DATETIME | No | - | Waktu masuk karantina |
| `disposed_at` | DATETIME | Yes | - | Waktu eksekusi pemusnahan |
| `created_at` | TIMESTAMP | Yes | - | Waktu dibuat |
| `updated_at` | TIMESTAMP | Yes | - | Waktu diperbarui |

### 5.10 `audit_logs`
| Column | Type | Nullable | Key | Description |
| :--- | :--- | :-: | :-: | :--- |
| `id` | BIGINT UNSIGNED | No | PK | Primary identifier |
| `user_id` | BIGINT UNSIGNED | Yes | FK, IDX | User pelaku aksi (`users.id`; nullable untuk aksi sistem) |
| `action` | VARCHAR(64) | No | IDX | Nama aksi (misal `receipt.created`, `stock.dispensed_fefo`, `return.approved`) |
| `auditable_type` | VARCHAR(120) | No | IDX* | Nama model target |
| `auditable_id` | BIGINT UNSIGNED | No | IDX* | ID record target |
| `description` | VARCHAR(255) | No | - | Ringkasan aksi dalam Bahasa Indonesia |
| `old_values` | JSON | Yes | - | Snapshot nilai sebelum perubahan |
| `new_values` | JSON | Yes | - | Snapshot nilai sesudah perubahan |
| `ip_address` | VARCHAR(45) | Yes | - | Alamat IP klien |
| `user_agent` | VARCHAR(255) | Yes | - | User agent browser |
| `created_at` | TIMESTAMP | No | IDX | Waktu log dicatat (immutable, tanpa `updated_at`) |

---

## 6. Relationship Explanation

| Child Table | Foreign Key | Parent Table | `ON DELETE` | Alasan |
| :--- | :--- | :--- | :---: | :--- |
| `medicines` | `default_location_id` | `storage_locations.id` | `SET NULL` | Jika rak default dinonaktifkan/diganti, data obat tetap utuh |
| `goods_receipts` | `supplier_id` | `suppliers.id` | `RESTRICT` | Faktur penerimaan terikat ke PBF pengirim |
| `goods_receipts` | `received_by` | `users.id` | `RESTRICT` | Penginput faktur harus selalu terlacak |
| `medicine_batches` | `medicine_id` | `medicines.id` | `RESTRICT` | Batch tidak boleh kehilangan identitas SKU |
| `medicine_batches` | `goods_receipt_id` | `goods_receipts.id` | `RESTRICT` | Batch harus terlacak ke faktur asalnya |
| `medicine_batches` | `supplier_id` | `suppliers.id` | `RESTRICT` | Menjaga integritas relasi batas retur PBF |
| `medicine_batches` | `storage_location_id` | `storage_locations.id` | `RESTRICT` | Batch aktif harus memiliki posisi rak |
| `stock_movements` | `medicine_id` | `medicines.id` | `RESTRICT` | Kartu stok SKU bersifat permanen |
| `stock_movements` | `medicine_batch_id` | `medicine_batches.id` | `RESTRICT` | Kartu stok batch bersifat permanen |
| `stock_movements` | `performed_by` | `users.id` | `RESTRICT` | Akuntabilitas petugas mutasi |
| `supplier_returns` | `supplier_id` | `suppliers.id` | `RESTRICT` | Nota retur terikat PBF tujuan |
| `supplier_returns` | `medicine_batch_id` | `medicine_batches.id` | `RESTRICT` | Nota retur terikat batch spesifik |
| `supplier_returns` | `requested_by`, `approved_by` | `users.id` | `RESTRICT` | Akuntabilitas pengaju & approver |
| `disposal_records` | `medicine_batch_id` | `medicine_batches.id` | `RESTRICT` | Berita acara terikat batch expired |
| `disposal_records` | `quarantined_by`, `approved_by` | `users.id` | `RESTRICT` | Akuntabilitas petugas & Apoteker |
| `audit_logs` | `user_id` | `users.id` | `SET NULL` | Log audit tetap utuh meski akun diarsipkan |

---

## 7. Indexing Strategy

Selain Primary Key dan Foreign Key otomatis, index komposit berikut wajib dibuat untuk menjaga performa query Dashboard, FEFO, Deadstock, dan Audit:

1. **`medicine_batches`:**
   - `idx_batches_fefo` on `(medicine_id, status, expired_at, id)` → Mempercepat query alokasi FEFO & antrean batch lebih awal pada kalkulasi Deadstock.
   - `idx_batches_expiry_status` on `(status, expired_at)` → Mempercepat KPI Rupiah-at-Risk, Expiry Cliff Chart 12 bulan, dan filter Expiry Radar.
   - `idx_batches_location_status` on `(storage_location_id, status)` → Mempercepat render 2D Shelf Heatmap & Bin Inspector.
   - `idx_batches_supplier_medicine` on `(supplier_id, medicine_id)` → Mempercepat lookup return window & perbandingan supplier.
2. **`stock_movements`:**
   - `idx_movements_medicine_occurred` on `(medicine_id, occurred_at)` → Mempercepat Kartu Stok per obat & perhitungan burn rate 90 hari.
   - `idx_movements_batch_occurred` on `(medicine_batch_id, occurred_at)` → Mempercepat Kartu Stok per batch.
   - `idx_movements_type_occurred` on `(movement_type, occurred_at)` → Mempercepat agregasi `out_fefo` untuk Deadstock Radar.
3. **`audit_logs`:**
   - `idx_audit_created` on `(created_at)` → Mempercepat pagination Global Audit Trail terbaru.
   - `idx_audit_entity` on `(auditable_type, auditable_id)` → Mempercepat filter log per entitas.
   - `idx_audit_user` on `(user_id, created_at)` → Mempercepat filter log per petugas.

---

## 8. Constraints

### 8.1 Unique Constraints
- `users.email`
- `suppliers.code`
- `storage_locations.code`
- `storage_locations(zone, grid_row, grid_col)` → Mencegah dua sel rak bertumpuk di koordinat 2D yang sama.
- `medicines.sku`
- `goods_receipts.receipt_number`
- `goods_receipts(supplier_id, invoice_number)` → Mencegah input ganda nomor faktur yang sama dari PBF yang sama.
- `supplier_returns.return_number`
- `disposal_records.disposal_number`

### 8.2 Check Constraints (MySQL 8.0)
- `suppliers.return_window_days > 0`
- `storage_locations.max_capacity_units > 0`
- `medicine_batches.initial_qty > 0`
- `medicine_batches.current_qty >= 0`
- `medicine_batches.current_qty <= medicine_batches.initial_qty`
- `medicine_batches.unit_price >= 0`
- `stock_movements.balance_after >= 0`

### 8.3 Struktur JSON Fields
- **`goods_receipts.ocr_metadata`:**
  ```json
  {
    "source": "gemini_vision | demo_sample",
    "model": "gemini-2.5-flash",
    "overall_confidence": 0.94,
    "sample_id": "sample_pbf_kimia_farma",
    "lines_extracted": 5,
    "warnings": ["Baris 3: harga naik +15.2% vs pembelian terakhir"]
  }
  ```
- **`audit_logs.old_values` & `new_values`:** Menyimpan pasangan key-value perubahan field yang relevan saja (tanpa field sensitif seperti password/token).

---

## 9. Data Integrity Rules

1. **Atomicity & Pessimistic Locking:** Setiap operasi yang mengubah `medicine_batches.current_qty` atau `status` wajib berjalan di dalam `DB::transaction()` dan mengunci baris target dengan `->lockForUpdate()`.
2. **Konsistensi Ledger:** Untuk setiap mutasi pada `stock_movements`, nilai `balance_after` harus selalu sama dengan `balance_before + quantity_delta`, dan harus identik dengan `medicine_batches.current_qty` setelah mutasi selesai.
3. **Expired Lock Invariant:** Batch dengan `expired_at <= CURRENT_DATE()` tidak boleh pernah menerima mutasi `out_fefo`, meskipun `status` database masih `active` (misalnya saat pergantian tengah malam sebelum job atau aksi karantina berjalan).
4. **Urutan Migrasi Wave 1 vs Wave 2:** Seluruh 8 tabel Wave 1 (`users`, `suppliers`, `storage_locations`, `medicines`, `goods_receipts`, `medicine_batches`, `stock_movements`, `audit_logs`) dapat dimigrasikan pada Wave 1, sedangkan `supplier_returns` dan `disposal_records` dimigrasikan pada Wave 2 (atau disiapkan lebih awal sesuai urutan modul di `TASKS.md`).

---

## 10. Security Considerations

1. **Tidak Ada Data Rahasia di JSON Audit/OCR:** `audit_logs` dan `ocr_metadata` dilarang menyimpan `password`, `remember_token`, atau `GEMINI_API_KEY`.
2. **Proteksi Path File Privat:** Kolom `invoice_image_path` dan `evidence_photo_path` hanya menyimpan path relatif pada disk `private` (`storage/app/private/...`), tidak pernah berada di `public/` dan tidak dapat diakses langsung via URL statis tanpa melewati Policy Laravel.
3. **Least-Privilege Database User:** Pada environment produksi, akun MySQL aplikasi hanya diberi hak akses DML (`SELECT`, `INSERT`, `UPDATE`, `DELETE`) pada schema aplikasi tanpa hak `SUPER` atau akses ke database sistem lain.
