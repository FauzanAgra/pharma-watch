# ADR 0001: Pemilihan MySQL 8.0, Pemisahan SKU-Batch, dan Stock Ledger *Append-Only*

- **Status:** Accepted
- **Date:** 2026-12-01

## Context
Pada versi awal aplikasi (November 2023), data obat disimpan dalam satu tabel flat di mana satu obat hanya memiliki satu stok dan satu tanggal kadaluarsa, lalu angka stok langsung di-overwrite saat ada perubahan. Pendekatan ini gagal menangani kondisi nyata apotek di mana satu SKU memiliki banyak batch dengan ED berbeda, tidak bisa menegakkan FEFO, dan tidak menyediakan riwayat mutasi (Kartu Stok).

## Decision
1. Menggunakan **MySQL 8.0** (InnoDB) sebagai database relasional utama dengan mode strict dan transaksi ACID.
2. Memisahkan tabel **`medicines`** (identitas SKU) dan **`medicine_batches`** (batch spesifik, ED, harga beli, supplier, lokasi rak).
3. Menerapkan tabel **`stock_movements`** bersifat *append-only* sebagai buku besar (*ledger*) untuk setiap perubahan stok (`in`, `out_fefo`, `return_out`, `quarantine_move`, `disposal_out`, `adjustment`), dijalankan di dalam `DB::transaction()` dengan `lockForUpdate()`.

## Alternatives Considered
- **Single-table product stock + JSON batches:** Sulit di-index untuk query FEFO (`expired_at ASC`), rawan race condition, dan tidak bisa mengikat FK retur/pemusnahan ke batch spesifik.
- **SQLite untuk produksi:** Kurang optimal untuk konkurensi row-level locking (`FOR UPDATE`) dibanding MySQL 8.0 yang juga sudah tersedia di lingkungan target pengguna.

## Consequences
- **Positif:** Akurasi FEFO 100%, histori harga per penerimaan terjaga untuk *Price Spike Alert*, Kartu Stok Digital akurat tanpa rekonstruksi manual, dan mencegah stok negatif saat transaksi bersamaan.
- **Negatif:** Query stok total per obat membutuhkan agregasi `SUM(current_qty)` dari batch aktif (dimitigasi dengan composite index `idx_batches_fefo`).
