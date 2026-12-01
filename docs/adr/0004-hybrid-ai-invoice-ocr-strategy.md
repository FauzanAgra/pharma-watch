# ADR 0004: Strategi Hybrid AI Scan Faktur (Gemini Vision API + Sample Demo Terkurasi)

- **Status:** Accepted
- **Date:** 2026-12-01

## Context
Salah satu fitur unggulan PharmaWatch adalah *AI Scan Faktur* untuk mengisi form penerimaan multi-baris secara otomatis. Namun ketergantungan penuh pada API AI eksternal berisiko gagal saat demo jika `GEMINI_API_KEY` belum diisi, kuota habis, atau jaringan bermasalah.

## Decision
Menerapkan arsitektur **Hybrid** di `InvoiceOcrService`:
1. **Live Vision Mode:** Jika pengguna mengunggah foto/PDF faktur dan `GEMINI_API_KEY` tersedia, backend memanggil Gemini Vision API (`gemini-2.5-flash` secara default, timeout `15 detik`, dengan `responseMimeType: application/json`) untuk mengekstrak supplier, nomor faktur, tanggal, dan daftar baris obat.
2. **Curated Demo Sample Mode:** Menyediakan 3 contoh faktur PBF Indonesia bawaan (`resources/demo-invoices/`) dengan hasil ekstraksi JSON terkurasi lengkap dengan koordinat highlight untuk *50/50 Split-View*. Jika upload live gagal karena error/tanpa API key saat `DEMO_MODE=true`, sistem memberi pesan fallback yang jelas agar user tetap bisa menguji fitur dengan sample bawaan atau input manual.

## Alternatives Considered
- **Client-side Tesseract.js OCR:** Akurasi jauh lebih rendah untuk tabel faktur PBF berbahasa Indonesia yang bervariasi dan membebani browser klien.
- **100% Mock tanpa AI sungguhan:** Mengurangi kredibilitas teknis saat ditinjau oleh technical reviewer.

## Consequences
- **Positif:** Fitur AI benar-benar bekerja pada faktur nyata sekaligus dijamin 100% anti-gagal saat demo portofolio atau testing otomatis.
- **Negatif:** Membutuhkan pemeliharaan kontrak JSON yang identik antara parser Gemini Vision dan payload sample bawaan.
