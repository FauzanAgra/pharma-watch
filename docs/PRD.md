# Product Requirements Document (PRD) — PharmaWatch

## 1. Document Information

| Atribut | Nilai |
| :--- | :--- |
| **Nama Produk** | **PharmaWatch** — *Pharmacy Expiry Intelligence & Loss Prevention Platform* |
| **Versi Dokumen** | `1.0.0` |
| **Status** | `Draft — Menunggu Approval Phase 1` |
| **Tanggal** | `2026-12-01` |
| **Tech Stack** | Laravel 13 (`^13.0`), Fortify, Wayfinder, Inertia.js v3, React 19, TypeScript, Tailwind CSS v4, shadcn/ui, MySQL 8.0, Gemini Vision API, DomPDF (`barryvdh/laravel-dompdf ^3.1.2`), Pest v5 |
| **Bahasa Antarmuka** | Bahasa Indonesia dengan istilah farmasi & operasional standar (`Batch`, `Expired`, `FEFO`, `Rupiah-at-Risk`, `Stock Ledger`, `PBF`, `SKU`, `OCR`, `RBAC`) |
| **Arah Visual** | Opsi A — *"Clinical Mint & Crisp Ledger"* (`#F7F9FA` canvas, `#FFFFFF` card, `#E5E9EF` 1px border, `#0D7A6F` Deep Clinical Teal, `tabular-nums`) |

---

## 2. Executive Summary

**PharmaWatch** adalah platform web pemantauan kadaluarsa obat (*expiry intelligence*) dan pencegahan kerugian finansial (*loss prevention*) untuk apotek dan klinik. Proyek ini merupakan evolusi dan perancangan ulang (*revamp*) dari aplikasi pelacak kadaluarsa sederhana (November 2023, Laravel + Bootstrap) yang dulunya hanya mendigitalkan pencatatan Excel dan pewarnaan 3 status pasif.

PharmaWatch mengubah pencatatan stok pasif menjadi sistem operasional berbasis **multi-batch**, **stock ledger (mutasi teraudit)**, **FEFO (*First Expired First Out*)**, **kalkulasi Rupiah-at-Risk**, **radar deadstock**, **2D Interactive Shelf Heatmap**, dan **Hybrid AI Scan Faktur** (*50/50 Split-View Evidence UI*). Selain siap pakai di operasional nyata, aplikasi ini dirancang sebagai proyek portofolio *flagship* dengan pengalaman *Zero-Friction Demo* (1-Click Role Switcher dan seed data realistis 6 bulan).

---

## 3. Background & Problem Statement

### Latar Belakang
Pada versi awal (November 2023), klien membutuhkan pengganti Excel untuk menyortir obat berdasarkan tanggal kadaluarsa (*expired date / ED*) dengan 3 warna alert (Merah `< 6 bulan`, Kuning `6–12 bulan`, Hijau `> 12 bulan`), pencatatan penerimaan multi-input (hingga 6 obat sekaligus beserta sumber, harga, stok, total harga, ED), serta pelacakan siapa penginputnya.

### Masalah pada Pendekatan Lama
1. **Alert Pasif Tanpa Konteks Finansial:** Warna merah/kuning/hijau saja tidak menjawab *"berapa rupiah kerugian yang terancam hangus?"* dan *"tindakan apa yang harus dilakukan sekarang?"*
2. **Satu Obat Digabung Menjadi Satu Tanggal ED:** Di dunia nyata, satu SKU obat (misal *Paracetamol 500mg*) memiliki banyak *batch* dengan nomor batch, tanggal ED, harga beli, supplier, dan lokasi rak berbeda.
3. **Tidak Ada Pengaman FEFO saat Obat Keluar:** Staf gudang sering mengambil batch yang paling mudah dijangkau, bukan yang paling dekat ED-nya, sehingga batch lama menumpuk hingga expired.
4. **Terlewatnya Batas Retur PBF:** Distributor farmasi (PBF) memiliki aturan batas retur (misal H-90 atau H-120 hari sebelum ED). Tanpa countdown batas retur per supplier, peluang menyelamatkan modal sering terlewat.
5. **Input Faktur Manual Lambat & Rawan Salah Ketik:** Memasukkan banyak baris item dari faktur kertas secara manual memakan waktu dan rentan kesalahan harga/ED, serta tidak mendeteksi lonjakan harga mendadak dari supplier.
6. **Tidak Ada Jejak Mutasi (Kartu Stok) & Pengamanan Obat Expired:** Kolom `created_by` saja tidak cukup untuk audit farmasi, dan obat yang sudah expired tidak boleh sekadar dihapus (*hard delete*).

---

## 4. Product Vision

Menjadi pusat kendali (*Command Center*) inventaris farmasi yang tenang, akurat, dan proaktif—mengubah data penerimaan, stok, harga, dan tanggal kadaluarsa menjadi keputusan cepat untuk menyelamatkan kas apotek, menjaga kepatuhan FEFO, dan memudahkan audit operasional.

---

## 5. Goals & Objectives

| ID | Tujuan | Indikator Keberhasilan |
| :--- | :--- | :--- |
| **G-01** | Mencegah kerugian akibat obat expired | Menampilkan **Rupiah-at-Risk**, **Deadline Retur PBF**, dan **Prediksi Deadstock** secara real-time di Dashboard. |
| **G-02** | Mempercepat & mengamankan penerimaan faktur | Form multi-input dinamis + **Hybrid AI Scan Faktur** (*50/50 Split-View*) + **Live Price Spike Alert**. |
| **G-03** | Menegakkan kepatuhan operasional farmasi | Pemisahan SKU vs Batch, pengeluaran otomatis **FEFO**, penguncian batch expired, dan **Kartu Stok Digital** *append-only*. |
| **G-04** | Memudahkan pencarian fisik obat di gudang | **2D Interactive Shelf Heatmap** yang menyorot rak bermasalah berdasarkan status ED terparah di dalamnya. |
| **G-05** | Menjadi showcase portofolio modern full-stack | Alur demo 2 menit yang mulus (*Zero-Friction Demo*) dengan arsitektur Laravel 13 + Inertia v3 + React 19 + TypeScript + Tailwind v4. |

---

## 6. Target Users

1. **Apoteker Penanggung Jawab (Apoteker / Admin)** di apotek ritel independen atau klinik pratama/utama.
2. **Tenaga Teknis Kefarmasian / Staf Gudang (TTK)** yang menangani penerimaan barang dari PBF dan pengeluaran harian.
3. **Pengunjung Portofolio / Recruiter / Technical Reviewer** yang mengevaluasi kualitas produk, UX, dan arsitektur kode melalui *Demo Mode*.

---

## 7. User Personas

### Persona 1 — apt. Rina Kartika, S.Farm (Apoteker / Admin)
- **Usia & Peran:** 31 tahun, Apoteker Penanggung Jawab yang memantau profitabilitas dan kepatuhan stok.
- **Pain Points:** Sering kaget menemukan obat senilai jutaan rupiah sudah lewat ED di rak belakang; kesulitan mengecek apakah harga beli dari PBF naik diam-diam; butuh laporan retur & pemusnahan yang rapi.
- **Kebutuhan:** Dashboard ringkas yang langsung menunjukkan nilai uang terancam, daftar batch yang mendekati batas retur PBF, audit trail siapa melakukan apa, dan wewenang approval retur/pemusnahan.

### Persona 2 — Budi Santoso (Staf Gudang / TTK)
- **Usia & Peran:** 25 tahun, bertugas menerima kiriman faktur harian dan menyiapkan obat keluar.
- **Pain Points:** Capek mengetik 5–15 baris item faktur kertas satu per satu; sering bingung batch mana yang harus diambil duluan saat stok menumpuk di beberapa rak.
- **Kebutuhan:** Scan foto faktur yang langsung mengisi form multi-input, notifikasi lokasi rak yang jelas, dan alokasi otomatis FEFO saat mencatat obat keluar.

### Persona 3 — Technical Reviewer / Recruiter (Demo Visitor)
- **Peran:** Mengevaluasi kemampuan *full-stack engineering* dan *product thinking* dalam waktu 2–5 menit.
- **Kebutuhan:** Langsung masuk ke aplikasi tanpa registrasi manual (*1-Click Role Switcher*), data seed realistis yang langsung menampilkan grafik & alert hidup, serta contoh faktur bawaan untuk menguji fitur AI Scan tanpa perlu mencari file gambar sendiri.

---

## 8. User Roles & Permissions

Sistem menerapkan **Role-Based Access Control (RBAC)** dengan 2 peran utama:

| Kapabilitas / Modul | `pharmacist` (Apoteker / Admin) | `warehouse_staff` (Staf Gudang / TTK) |
| :--- | :---: | :---: |
| Akses Command Center Dashboard & Shelf Heatmap | Ya | Ya |
| Lihat Expiry Radar & Deadstock Badge | Ya | Ya |
| Lihat Kartu Stok Digital | Ya | Ya |
| Input Penerimaan Barang (Manual & AI Scan Faktur) | Ya | Ya |
| Input Pengeluaran Obat (FEFO Stock Out) | Ya | Ya |
| Ajukan Draft Retur PBF *(Wave 2)* | Ya | Ya |
| Approve / Selesaikan Retur PBF & Cetak Nota Retur PDF *(Wave 2)* | Ya | **Tidak** |
| Pindahkan Batch Expired ke Karantina *(Wave 2)* | Ya | Ya |
| Approve Pemusnahan & Cetak Berita Acara PDF *(Wave 2)* | Ya | **Tidak** |
| Kelola Master Obat, Supplier (Aturan Retur), & Lokasi Rak | Ya | **Lihat Saja** |
| Lihat Global Audit Log | Ya | **Tidak** |
| Kelola Akun Pengguna | Ya | **Tidak** |
| Switch Role via Demo Bar *(hanya saat `DEMO_MODE=true`)* | Ya | Ya |

---

## 9. Business Processes & Formulas

Seluruh perhitungan bisnis berikut bersifat **deterministik**, dijalankan di *Service Layer* backend, dan wajib konsisten di seluruh tampilan:

### 9.1 Klasifikasi 4-Tier Kadaluarsa (*3+1 Tier*)
Dihitung dari selisih hari kalender: `days_until_expiry = today.diffInDays(expired_at, false)` (positif jika belum lewat, `<= 0` jika hari ini atau sudah lewat):
- **`expired` (Kadaluarsa):** `days_until_expiry <= 0` → Batch **terkunci otomatis** (tidak dapat dipilih oleh FEFO dispensing).
- **`critical` (Merah — Kritis):** `1 <= days_until_expiry <= 180` (kurang dari ~6 bulan).
- **`warning` (Kuning — Waspada):** `181 <= days_until_expiry <= 365` (6 sampai 12 bulan).
- **`safe` (Hijau — Aman):** `days_until_expiry > 365` (lebih dari 12 bulan).

### 9.2 Valuasi Rupiah-at-Risk
$$\text{Rupiah-at-Risk} = \sum (\text{current\_qty} \times \text{unit\_price})$$
Dihitung untuk seluruh batch berstatus `active` atau `quarantined` yang memiliki `days_until_expiry <= 180` (mencakup tier `expired` dan `critical`).

### 9.3 Countdown Batas Retur PBF (*Return Window*)
Setiap supplier (PBF) memiliki aturan `return_window_days` (misal `90` atau `120` hari sebelum ED):
- `return_deadline = expired_at - supplier.return_window_days`
- `days_to_return_deadline = today.diffInDays(return_deadline, false)`
- **Masuk KPI "Deadline Retur Terdekat":** batch `active` dengan `current_qty > 0`, `days_until_expiry > 0`, dan `0 <= days_to_return_deadline <= 30`.
- **Terlewat (*Missed Window*):** `days_to_return_deadline < 0` dan `days_until_expiry > 0`.

### 9.4 Deadstock / Waste Risk Radar (90-Day Burn Rate + Antrean FEFO)
Untuk mengevaluasi apakah suatu batch aktif berisiko tidak habis sebelum ED meskipun masih di zona Kuning (`<= 365` hari):
1. Hitung rata-rata pemakaian harian obat (`SKU`) selama 90 hari terakhir dari ledger `out_fefo`:
   $$\text{avg\_daily\_burn} = \frac{|\sum \text{quantity\_delta (out\_fefo, 90 hari terakhir)}|}{90}$$
2. Hitung proyeksi kebutuhan obat hingga tanggal ED batch tersebut:
   $$\text{projected\_demand\_until\_ed} = \lfloor \text{avg\_daily\_burn} \times \max(0, \text{days\_until\_expiry}) \rfloor$$
3. Kurangi dengan total stok batch aktif lain pada obat yang sama yang memiliki `expired_at` lebih awal (karena antrean FEFO menghabiskan batch lebih dulu):
   $$\text{available\_demand\_for\_batch} = \max(0, \text{projected\_demand\_until\_ed} - \text{cumulative\_earlier\_active\_batch\_stock})$$
4. Hitung proyeksi sisa terbuang:
   $$\text{projected\_waste\_qty} = \max(0, \text{current\_qty} - \text{available\_demand\_for\_batch})$$
5. **Status Deadstock Risk (`is_deadstock_risk = true`):** Jika `days_until_expiry <= 365` dan `days_until_expiry > 0`, **DAN** salah satu terpenuhi:
   - `projected_waste_qty > 0`, **ATAU**
   - `avg_daily_burn == 0` dengan usia stok minimal `30` hari sejak batch pertama obat masuk.

### 9.5 Live Price Spike Alert
Saat penerimaan obat baru untuk `medicine_id` tertentu dengan harga beli `new_price`, sistem mencari `last_price` (harga beli terbaru sebelumnya dari `medicine_batches` untuk `medicine_id` yang sama):
- Jika `last_price > 0`:
  $$\text{price\_change\_pct} = \text{round}\left(\frac{\text{new\_price} - \text{last\_price}}{\text{last\_price}} \times 100, 2\right)$$
- Jika `price_change_pct > threshold` (default `10%`, dikonfigurasi via `PHARMAWATCH_PRICE_SPIKE_THRESHOLD_PCT`), sistem menampilkan badge peringatan kenaikan harga pada baris input dan menyimpannya ke `price_change_pct`.

### 9.6 Alokasi Otomatis FEFO (*First Expired First Out*)
Saat pengeluaran obat sejumlah `requested_qty` untuk `medicine_id`:
1. Kunci baris batch terkait di dalam `DB::transaction()` menggunakan `lockForUpdate()`.
2. Ambil hanya batch dengan syarat: `status = 'active'`, `current_qty > 0`, dan `expired_at > today`.
3. Urutkan berdasarkan `expired_at ASC, id ASC`.
4. Jika total stok aktif layak pakai `< requested_qty`, tolak transaksi dengan error domain yang jelas (`InsufficientActiveStockException`).
5. Potong stok secara berurutan dari batch paling awal hingga `requested_qty` terpenuhi; jika `current_qty` menjadi `0`, ubah `status` batch menjadi `depleted`.
6. Catat setiap potongan per batch ke `stock_movements` (`movement_type = 'out_fefo'`) beserta `balance_before` dan `balance_after`.

### 9.7 Aturan Warna 2D Shelf Heatmap
Untuk setiap sel lokasi rak (`storage_locations`):
- **Prioritas Status Terparah (*Worst-Tier Rule*):** `expired` > `critical` > `warning` > `safe` > `empty` (jika total `current_qty == 0`).
- **Kapasitas Terisi (*Occupancy %*):** `min(100, round((SUM(current_qty) / max_capacity_units) * 100))`.

---

## 10. Functional Requirements

| ID | Nama Fitur | Wave | Prioritas | Deskripsi Ringkas |
| :--- | :--- | :---: | :---: | :--- |
| **FR-001** | Autentikasi & Manajemen Sesi | W1 | High | Login/logout berbasis Laravel Fortify dengan proteksi sesi dan CSRF. |
| **FR-002** | RBAC (Apoteker & Staf Gudang) | W1 | High | Pembatasan menu dan aksi backend via Laravel Policies untuk `pharmacist` dan `warehouse_staff`. |
| **FR-003** | Zero-Friction Demo Mode | W1 | High | 1-Click Role Switcher (*Apoteker* / *Staf Gudang*) saat `DEMO_MODE=true` + rich seed data 6 bulan. |
| **FR-004** | Master Obat (SKU) | W1 | High | CRUD data obat (SKU, nama, generik, kategori, bentuk sediaan, satuan utama, batas stok minimum, syarat penyimpanan). |
| **FR-005** | Master Supplier (PBF) & Aturan Retur | W1 | High | CRUD PBF termasuk `return_window_days` (batas hari retur sebelum ED). |
| **FR-006** | Master Lokasi Rak & Zona | W1 | High | Pengelolaan rak pada zona `ambient`, `cold_chain`, `controlled`, `quarantine` lengkap dengan koordinat grid 2D (`rack_group`, `grid_row`, `grid_col`, `max_capacity_units`). |
| **FR-007** | Command Center KPI Cards | W1 | High | Menampilkan 4 KPI utama: Total Nilai Aset Aktif, Rupiah-at-Risk, Deadline Retur Terdekat, dan Prediksi Deadstock. |
| **FR-008** | Interactive Expiry Cliff Chart | W1 | High | Grafik batang nilai rupiah & jumlah batch yang akan expired dalam 12 bulan ke depan; klik bar memfilter daftar batch bulan tersebut. |
| **FR-009** | 2D Interactive Shelf Heatmap + Bin Inspector | W1 | High | Peta visual sel rak per zona; klik sel membuka drawer/panel inspeksi daftar batch di rak tersebut beserta urutan FEFO. |
| **FR-010** | Smart Multi-Input Goods Receipt | W1 | High | Form penerimaan faktur (header + 1..N baris obat dinamis) dengan validasi duplikat `(supplier_id, invoice_number)` dan kalkulasi subtotal/grand total otomatis. |
| **FR-011** | Hybrid AI Scan Faktur (50/50 Split-View) | W1 | High | Upload foto/PDF faktur (Gemini Vision API server-side) atau pilih 1 dari 3 contoh faktur bawaan untuk auto-fill baris penerimaan dengan indikator confidence. |
| **FR-012** | Live Price Spike Alert | W1 | High | Peringatan otomatis saat input penerimaan jika harga beli naik >10% dibanding pembelian terakhir obat yang sama. |
| **FR-013** | Expiry Radar (3+1 Tier) & Segmented Bar | W1 | High | Daftar batch terkelompok/filterable berdasarkan 4 tier (`expired`, `critical`, `warning`, `safe`) dengan segmented proportional bar interaktif di atas tabel. |
| **FR-014** | Deadstock / Waste Risk Detector | W1 | High | Menampilkan badge `"Risiko Sisa ±X [satuan]"` pada batch berisiko tidak habis sebelum ED berdasarkan burn rate 90 hari. |
| **FR-015** | Smart FEFO Stock Out | W1 | High | Pengeluaran obat berdasarkan SKU + Qty dengan live preview alokasi batch FEFO sebelum konfirmasi simpan. |
| **FR-016** | Digital Stock Card (Kartu Stok) | W1 | High | Riwayat mutasi stok *append-only* per obat & per batch (tanggal, tipe, referensi, masuk/keluar, saldo sebelum-sesudah, PIC). |
| **FR-017** | Global Audit Trail | W1 | Medium | Log aktivitas seluruh mutasi & perubahan penting lengkap dengan aktor, deskripsi, dan timestamp (khusus Apoteker). |
| **FR-018** | Workflow Retur Supplier & Nota Retur PDF | W2 | High | Pengajuan retur batch dalam *return window*, approval oleh Apoteker, pemotongan stok (`return_out`), dan generate Nota Retur PDF. |
| **FR-019** | Karantina & Berita Acara Pemusnahan PDF | W2 | High | Pemindahan batch expired ke karantina (`quarantine_move`), eksekusi pemusnahan dengan saksi & bukti foto (`disposal_out`), dan cetak Berita Acara Pemusnahan PDF. |
| **FR-020** | Expiry Calendar View | W2 | Medium | Tampilan kalender bulanan pada modul Expiry Radar untuk melihat sebaran tanggal ED harian/bulanan. |
| **FR-021** | Supplier & Price Intelligence | W2 | Medium | Halaman perbandingan harga beli antar PBF dan grafik tren histori harga per obat. |
| **FR-022** | Export Laporan CSV/Excel | W2 | Low | Export data batch berisiko ED dan kartu stok ke format CSV. |
| **FR-023** | Multi-Satuan & QR Batch Label | W3 | Low | Konversi satuan (`Box -> Strip -> Tablet`) serta cetak & scan stiker QR per batch. |
| **FR-024** | Blind Stock Opname, Digest & Multi-Cabang | W3 | Low | Mode opname buta, ringkasan mingguan otomatis, dan rekomendasi transfer stok antar cabang. |

---

## 11. Non-Functional Requirements

| ID | Kategori | Spesifikasi |
| :--- | :--- | :--- |
| **NFR-001** | Keamanan & Otorisasi | Setiap endpoint mutasi wajib dilindungi autentikasi dan Laravel Policy; `warehouse_staff` wajib menerima `403 Forbidden` pada aksi khusus Apoteker. |
| **NFR-002** | Validasi Upload & Privasi File | Upload faktur/foto bukti dibatasi MIME (`jpg`, `jpeg`, `png`, `webp`, `pdf`) maks `5 MB`, disimpan di disk `private` dan hanya diakses via route streaming terotorisasi. |
| **NFR-003** | Kerahasiaan Kredensial | `GEMINI_API_KEY` dan kredensial DB hanya disimpan di `.env`, tidak pernah dikirim ke frontend Inertia props maupun di-commit ke Git. |
| **NFR-004** | Integritas Transaksi | Semua mutasi stok (`GoodsReceipt`, `FefoDispensing`, `SupplierReturn`, `Disposal`) wajib menggunakan `DB::transaction()` dan `lockForUpdate()` sehingga stok tidak pernah negatif. |
| **NFR-005** | Immutabilitas Audit | Tabel `stock_movements` dan `audit_logs` bersifat *append-only* (tanpa endpoint edit/hapus). |
| **NFR-006** | Performa & Efisiensi Query | Daftar halaman utama bebas query `N+1` (eager loading / agregasi terukur); timeout eksternal Gemini API maksimal `15 detik`. |
| **NFR-007** | Kejelasan Data Numerik | Angka mata uang (`Rp`), kuantitas, kode batch, dan tanggal ED wajib menggunakan `tabular-nums` dan format lokal Indonesia yang konsisten. |
| **NFR-008** | Aksesibilitas & Kontras | Kombinasi warna badge status 4-tier dan teks memenuhi kontras WCAG AA serta tidak mengandalkan warna saja (disertai label teks/ikon). |
| **NFR-009** | Testabilitas | Seluruh formula bisnis inti dan batasan RBAC wajib tercakup automated test Pest v5 (`php artisan test`). |

---

## 12. User Stories

- **US-001 (Demo Visitor):** Sebagai pengunjung portofolio, saya ingin langsung masuk ke dashboard dengan satu klik peran (*Apoteker* atau *Staf Gudang*) dan melihat data realistis sehingga saya bisa menguji seluruh fitur tanpa registrasi.
- **US-002 (Apoteker):** Sebagai Apoteker, saya ingin melihat total nilai rupiah obat berisiko kadaluarsa (< 6 bulan) dan grafik proyeksi 12 bulan agar saya bisa mengambil tindakan penyelamatan aset lebih awal.
- **US-003 (Apoteker/Staf):** Sebagai petugas gudang, saya ingin melihat peta rak 2D berwarna sesuai kondisi ED terparah dan mengklik satu rak untuk melihat batch di dalamnya agar pencarian fisik di gudang jauh lebih cepat.
- **US-004 (Staf Gudang):** Sebagai Staf Gudang, saya ingin menginput penerimaan faktur multi-baris secara dinamis (atau otomatis dari scan foto/contoh faktur via AI) beserta lokasi raknya sehingga pekerjaan input faktur selesai dalam hitungan detik.
- **US-005 (Apoteker/Staf):** Sebagai petugas penerimaan, saya ingin mendapat peringatan langsung jika harga beli obat pada faktur naik lebih dari 10% dibanding pembelian terakhir agar anomali harga tidak lolos.
- **US-006 (Apoteker):** Sebagai Apoteker, saya ingin menyaring batch berdasarkan 4 status ED (Expired, Kritis <6 bln, Waspada 6–12 bln, Aman >12 bln) dan melihat batch mana yang berisiko menjadi *deadstock* meski masih zona kuning.
- **US-007 (Staf Gudang):** Sebagai Staf Gudang, saya ingin cukup memasukkan nama obat dan jumlah keluar saat pengeluaran barang, lalu sistem otomatis memotong batch dengan ED terdekat (FEFO) sambil menampilkan preview alokasinya.
- **US-008 (Apoteker):** Sebagai Apoteker, saya ingin memeriksa Kartu Stok Digital per obat dan Global Audit Log untuk mengetahui riwayat mutasi stok beserta siapa pelakunya.
- **US-009 (Apoteker):** *(Wave 2)* Sebagai Apoteker, saya ingin menyetujui pengajuan retur PBF untuk batch kritis yang masih dalam *return window* dan mencetak Nota Retur PDF.
- **US-010 (Apoteker):** *(Wave 2)* Sebagai Apoteker, saya ingin memproses pemusnahan obat yang sudah dikarantina beserta nama saksi dan mencetak Berita Acara Pemusnahan PDF.

---

## 13. Acceptance Criteria

- **AC-001 (Demo Switcher — FR-003):**
  - **Given** `PHARMAWATCH_DEMO_MODE=true` dan pengguna berada di halaman Login atau header aplikasi,
  - **When** pengguna mengklik tombol *"Masuk sebagai Apoteker"* atau *"Ganti ke Staf Gudang"*,
  - **Then** sesi langsung berpindah ke user seed peran tersebut tanpa input password manual dan diarahkan ke Dashboard.
- **AC-002 (Multi-Input Penerimaan & Price Spike — FR-010, FR-012):**
  - **Given** pengguna membuka form Penerimaan Barang dan memilih obat yang pembelian terakhirnya Rp 50.000,
  - **When** pengguna mengisi harga beli Rp 58.000 (+16%) dan menyimpan faktur dengan 3 baris obat,
  - **Then** badge peringatan `+16%` tampil sebelum disimpan, seluruh batch & mutasi `in` tersimpan dalam satu transaksi atomik, dan `goods_receipts.total_amount` sama dengan jumlah seluruh subtotal baris.
- **AC-003 (Hybrid AI Scan Faktur — FR-011):**
  - **Given** pengguna berada di halaman Penerimaan AI Split-View,
  - **When** pengguna memilih salah satu *Contoh Faktur Bawaan* (atau mengunggah gambar faktur valid ketika `GEMINI_API_KEY` aktif),
  - **Then** pratinjau faktur tampil di panel kiri dan baris hasil ekstraksi (obat/teks, batch, ED, qty, harga, indikator confidence) terisi otomatis di panel kanan siap direview sebelum disimpan.
- **AC-004 (Expiry Radar & Penguncian Expired — FR-013, FR-015):**
  - **Given** sebuah obat memiliki Batch A (ED kemarin, stok 20) dan Batch B (ED 4 bulan lagi, stok 30),
  - **When** Staf Gudang meminta pengeluaran 15 unit untuk obat tersebut,
  - **Then** Batch A diklasifikasikan sebagai `expired` dan **dilewati**, sementara seluruh 15 unit dialokasikan dari Batch B (tersisa 15).
- **AC-005 (FEFO Multi-Batch Split — FR-015):**
  - **Given** sebuah obat memiliki Batch X (ED 2 bulan lagi, stok 10) dan Batch Y (ED 8 bulan lagi, stok 25),
  - **When** Staf Gudang mengeluarkan 15 unit,
  - **Then** sistem memotong 10 unit dari Batch X (status berubah menjadi `depleted`) dan 5 unit dari Batch Y (tersisa 20), serta mencatat 2 baris mutasi `out_fefo` di `stock_movements`.
- **AC-006 (Deadstock Radar — FR-014):**
  - **Given** sebuah batch memiliki stok `current_qty = 100`, `days_until_expiry = 180` (zona kritis/waspada), tidak ada batch lebih awal, dan rata-rata pemakaian 90 hari terakhir adalah `0.2` unit/hari (proyeksi kebutuhan 36 unit),
  - **When** dashboard atau Expiry Radar dievaluasi,
  - **Then** batch tersebut ditandai berisiko deadstock dengan estimasi sisa terbuang `64` unit.
- **AC-007 (Shelf Heatmap Worst-Tier — FR-009):**
  - **Given** Rak `A-01` berisi 1 batch `safe` dan 1 batch `critical`,
  - **When** Command Center merender 2D Shelf Heatmap,
  - **Then** sel `A-01` menampilkan warna status `critical` dan saat diklik menampilkan kedua batch tersebut di Bin Inspector Drawer.
- **AC-008 (RBAC Boundary — FR-002):**
  - **Given** pengguna login sebagai `warehouse_staff`,
  - **When** pengguna mencoba mengakses Global Audit Log atau endpoint approval retur/pemusnahan,
  - **Then** sistem menolak permintaan dengan HTTP `403`.

---

## 14. MVP Scope (Wave 1)

Wave 1 mencakup seluruh kapabilitas inti untuk menjadikan PharmaWatch langsung fungsional dan mengesankan saat demo:
- Autentikasi (Fortify), RBAC 2 Role, dan 1-Click Demo Role Switcher + Rich Seeder.
- Master Obat, Master Supplier (dengan `return_window_days`), dan Master Lokasi Rak (4 zona + grid 2D).
- Command Center Dashboard (4 KPI, Expiry Cliff Chart 12 bulan, 2D Interactive Shelf Heatmap + Bin Inspector).
- Smart Multi-Input Receiving + Live Price Spike Alert + Hybrid AI Scan Faktur (*50/50 Split-View*).
- Expiry Radar (3+1 Tier + Segmented Filter Bar) + Deadstock Risk Badge.
- Smart FEFO Dispensing (preview + transaksi atomik).
- Digital Stock Card per Obat/Batch + Global Audit Trail.

---

## 15. Out of Scope

Hal-hal berikut **tidak termasuk** dalam cakupan PharmaWatch (Wave 1–2):
- Modul kasir / Point of Sale (POS), keranjang belanja pasien, dan integrasi payment gateway.
- Rekam medis elektronik (EMR), penulisan resep dokter, dan antrean poli.
- Integrasi eksternal BPJS Kesehatan, P-Care, atau SATUSEHAT.
- Sistem akuntansi umum (jurnal umum, neraca, laba rugi, pajak).
- Aplikasi mobile native (iOS/Android).

---

## 16. Development Waves

- **Wave 1 — Core MVP:** Pondasi Laravel 13 + React 19, Auth/RBAC/Demo, Master Data, Rich Seeder, Dashboard + Shelf Heatmap, Multi-Input Receiving + Hybrid AI OCR + Price Spike, Expiry Radar + Deadstock, FEFO Stock Out, Kartu Stok & Audit Trail.
- **Wave 2 — Operational Workflow & Reporting:** Retur PBF + Nota Retur PDF, Karantina & Berita Acara Pemusnahan PDF, Expiry Calendar View, Supplier & Price Intelligence, Export CSV.
- **Wave 3 — Polish & Intelligence:** Konversi Multi-Satuan, Cetak & Scan QR Batch, Blind Stock Opname, Weekly Expiry Digest, dan Transfer Stok Antar Cabang.

---

## 17. Dependencies

- PHP 8.4+, Composer 2.x, Node.js 20+, MySQL 8.0+ di lingkungan pengembangan/server.
- Paket resmi `laravel/react-starter-kit` (Laravel 13, Fortify, Wayfinder, Inertia v3, React 19, Tailwind CSS v4, shadcn/ui).
- `GEMINI_API_KEY` opsional untuk mode live Gemini Vision API (jika kosong/offline, demo tetap berjalan melalui mode Hybrid sample invoices).
- `barryvdh/laravel-dompdf` (`^3.1.2`) untuk kebutuhan generate PDF pada Wave 2.

---

## 18. Risks & Constraints

| Risiko / Kendala | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Kuota / koneksi Gemini API gagal saat demo** | Fitur AI Scan Faktur gagal saat presentasi portofolio | Gunakan pendekatan **Hybrid**: sediakan 3 contoh faktur bawaan dengan hasil ekstraksi terverifikasi + pesan fallback ramah jika API tidak tersedia. |
| **Kurva belajar React + Inertia + TypeScript** | Kecepatan development awal melambat | Gunakan pola standar Laravel 13 React Starter Kit + Wayfinder, komponen modular kecil, dan pisahkan seluruh kalkulasi bisnis di Laravel Service Layer. |
| **Race condition saat 2 staf mengeluarkan obat bersamaan** | Stok batch bisa menjadi minus atau ganda | Wajib bungkus mutasi stok dengan `DB::transaction()` dan pessimistic locking `lockForUpdate()`. |
| **Repo Git membengkak akibat file referensi/export** | Repo berat dan kotor | Terapkan `.gitignore` anti-bloat sejak awal inisialisasi sebelum instalasi dependensi. |

---

## 19. Success Metrics

1. **Kelengkapan MVP:** 100% requirement Wave 1 (`FR-001` s/d `FR-017`) terimplementasi dan terverifikasi.
2. **Kualitas & Keamanan:** Seluruh suite tes Pest v5 lulus (termasuk tes FEFO concurrency/ordering, formula 4-tier/deadstock/price spike, dan batasan RBAC), `tsc --noEmit` bebas error, dan build Vite sukses.
3. **Kesiapan Demo 2 Menit:** Pengunjung portofolio dapat menyelesaikan alur *Dashboard → Shelf Heatmap → AI Scan Faktur → FEFO Stock Out → Kartu Stok* dalam < 2 menit tanpa setup akun manual.
