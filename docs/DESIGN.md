# Design System (`DESIGN.md`) — PharmaWatch

## 1. Design Philosophy & Brand Direction

- **Arah Visual Terpilih:** **Opsi A — *"Clinical Mint & Crisp Ledger"*** (sintesis *Rxflow* + *Assay* + *Kinetra/Dispense*).
- **Tesis Desain:** Permukaan ledger klinis yang tenang, steril, dan berkontras tinggi di mana **warna hanya digunakan secara disiplin untuk menandai risiko kadaluarsa atau aksi utama**. Tidak ada efek "lampu lalu lintas" yang melelahkan mata selama shift apotek 8 jam—baris aman dibiarkan tenang agar batch yang kritis, kadaluarsa, atau mengalami lonjakan harga langsung menonjol secara alami.
- **Prinsip Utama:**
  1. **1 Warna = 1 Makna:** Hijau/Teal untuk aman/aksi utama, Amber untuk waspada/perlu tinjau, Coral/Merah untuk kritis <6 bulan, Crimson untuk expired terkunci.
  2. **Pisahkan "Stok" dan "Kadaluarsa":** Obat dengan stok penuh (`90%`) tetap bisa berisiko expired besok—keduanya selalu ditampilkan pada kolom terpisah.
  3. **Bukti di Samping Aksi:** Pada AI Scan Faktur (*50/50 Split-View*) dan *2D Shelf Heatmap*, pengguna selalu melihat sumber/lokasi fisik berdampingan dengan aksi eksekusinya.

---

## 2. Visual Identity & Color Palette (Hex + OKLCH + Tailwind CSS v4)

### 2.1 Tabel Token Warna Inti

| Peran Token | Hex | OKLCH | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Canvas (`--color-background`)** | `#F7F9FA` | `oklch(98% 0.004 220)` | Latar belakang utama workspace |
| **Card Surface (`--color-card`)** | `#FFFFFF` | `oklch(100% 0 0)` | Kartu KPI, tabel, panel kanan split-view |
| **Subtle / Evidence Canvas (`--color-muted`)** | `#EDF1F5` | `oklch(95.2% 0.007 240)` | Latar pratinjau dokumen faktur, hover baris halus |
| **Hairline Border (`--color-border`)** | `#E5E9EF` | `oklch(92.8% 0.008 245)` | Garis tepi `1px` semua kartu & tabel |
| **Strong Border (`--color-border-strong`)** | `#CBD5E1` | `oklch(86.9% 0.019 252)` | Border input aktif & sel rak terpilih |
| **Primary Ink (`--color-foreground`)** | `#0F172A` | `oklch(20.8% 0.042 265)` | Judul, angka utama, teks primer (kontras >15:1) |
| **Secondary Ink** | `#475569` | `oklch(44.6% 0.038 257)` | Label form, teks isi tabel |
| **Muted Ink (`--color-muted-foreground`)** | `#64748B` | `oklch(55.4% 0.041 257)` | Subjudul, metadata tanggal, placeholder |
| **Brand Primary (`--color-primary`)** | `#0D7A6F` | `oklch(52% 0.095 178)` | Tombol CTA utama, tab aktif, indikator FEFO |
| **Brand Primary Hover** | `#0A645B` | `oklch(45% 0.088 178)` | Hover state tombol primer |
| **Brand Soft Tint** | `#E6F4F1` | `oklch(95% 0.025 178)` | Latar nav item aktif & badge netral teal |
| **Focus Ring (`--color-ring`)** | `#0F9D8A` | `oklch(60% 0.105 178)` | Outline aksesibilitas keyboard (`2px`) |

### 2.2 Semantik 4-Tier Kadaluarsa & Anomali (Tonal Restraint)

| Status Tier | Ink | Dot / Accent | Background Tint | Border | Perilaku Baris Tabel |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`expired` (`≤ 0 hr`)** | `#991B1B` | `#DC2626` | `#FEF2F2` | `#FECACA` | Aksen border kiri `3px #DC2626` + tint `#FEF2F2/45` |
| **`critical` (`1–180 hr`)** | `#C2410C` | `#EA580C` | `#FFF7ED` | `#FED7AA` | Tint sangat tipis `#FFF7ED/35`, countdown tile menonjol |
| **`warning` (`181–365 hr`)** | `#A16207` | `#D97706` | `#FFFBEB` | `#FDE68A` | Baris putih bersih, hanya pill status amber |
| **`safe` (`> 365 hr`)** | `#047857` | `#10B981` | `#ECFDF5` | `#A7F3D0` | Baris putih tenang, badge mint lembut (tidak mencolok) |
| **Price Spike (`> 10%`)** | `#B45309` | `#D97706` | `#FEF3C7` | `#FCD34D` | Badge inline di baris input faktur |

### 2.3 Konfigurasi Tailwind CSS v4 (`resources/css/app.css`)

```css
@import "tailwindcss";

@custom-variant dark (&:where(.dark, .dark *));

@theme {
  --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, sans-serif;
  --font-mono: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, monospace;

  --color-background: #F7F9FA;
  --color-foreground: #0F172A;

  --color-card: #FFFFFF;
  --color-card-foreground: #0F172A;

  --color-muted: #EDF1F5;
  --color-muted-foreground: #64748B;

  --color-primary: #0D7A6F;
  --color-primary-hover: #0A645B;
  --color-primary-foreground: #FFFFFF;
  --color-primary-soft: #E6F4F1;

  --color-border: #E5E9EF;
  --color-border-strong: #CBD5E1;
  --color-ring: #0F9D8A;

  --color-tier-expired: #DC2626;
  --color-tier-expired-bg: #FEF2F2;
  --color-tier-expired-ink: #991B1B;

  --color-tier-critical: #EA580C;
  --color-tier-critical-bg: #FFF7ED;
  --color-tier-critical-ink: #C2410C;

  --color-tier-warning: #D97706;
  --color-tier-warning-bg: #FFFBEB;
  --color-tier-warning-ink: #A16207;

  --color-tier-safe: #10B981;
  --color-tier-safe-bg: #ECFDF5;
  --color-tier-safe-ink: #047857;

  --radius-sm: 4px;
  --radius-pill: 6px;
  --radius-control: 8px;
  --radius-card: 10px;
  --radius-drawer: 12px;
}

@layer base {
  * {
    @apply border-border;
  }

  body {
    @apply bg-background text-foreground font-sans antialiased;
  }
}
```

*(Mode default aplikasi adalah Light Mode untuk kejelasan shift apotek; token `.dark` opsional dapat ditambahkan pada Phase 4 tanpa mengubah semantik 4-tier.)*

---

## 3. Typography & Type Scale

- **UI Sans:** `Plus Jakarta Sans` (`400`, `500`, `600`, `700`) — modern, bersih, ramah untuk label Bahasa Indonesia yang agak panjang.
- **Data / Code Monospace:** `JetBrains Mono` (`400`, `500`, `600`) — khusus untuk **SKU** (`OBT-PCM500`), **No. Batch** (`AMX-2611A`), **No. Faktur**, dan **Kode Sel Rak** (`A-01`).
- **Wajib `tabular-nums`:** Terapkan `font-variant-numeric: tabular-nums` pada seluruh nominal `Rp`, kuantitas stok, persentase, dan tanggal ED agar kolom tabel sejajar presisi.

| Peran Tipografi | Ukuran & Line-Height | Weight | Catatan |
| :--- | :--- | :---: | :--- |
| **Page Title** | `24px / 1.25` | `700` | Sentence case (misal: `Command Center Inventaris`) |
| **KPI Anchor Value** | `30px / 1.15` | `700` | `tabular-nums`, tracking `-0.02em` |
| **KPI Support Value** | `24px / 1.2` | `700` | `tabular-nums` |
| **Section Heading** | `16px / 1.35` | `600` | Judul panel/kartu utama |
| **Card / Table Header** | `13px / 1.4` | `600` | Teks `#475569` |
| **Body & Table Cell** | `14px / 1.5` | `400–500` | Teks utama; panjang baris deskripsi `< 80 ch` |
| **Compact Meta / Badge** | `12px / 1.3` | `500–600` | Pill status, subtitle stok, timestamp |

**Aturan Microcopy:** Gunakan Bahasa Indonesia natural dengan kalimat aktif pada CTA (`Simpan Penerimaan`, `Konfirmasi Pengeluaran FEFO`, `Inspeksi Rak`), tanpa huruf kapital semua (*ALL-CAPS*) yang berlebihan di atas setiap judul.

---

## 4. Spacing, Border Radius, Elevation & Layout Grid

- **Skala Spasi Padat Operasional:** `4px`, `8px`, `12px`, `16px`, `20px`, `24px`.
- **Hierarki Radius (Dibedakan per Fungsi):**
  - `4px`: Progress bar stok & indikator mikro.
  - `6px`: Badge pill status 4-tier & sel rak 2D heatmap.
  - `8px`: Tombol, input form, dropdown.
  - `10px`: Kartu KPI, panel tabel, container chart.
  - `12px`: Slide-over drawer (*Bin Inspector*) & modal konfirmasi/Nota Retur.
- **Elevasi:** Kartu diam menggunakan **hairline border `1px solid #E5E9EF`** tanpa drop shadow berat. Shadow lembut (`0 12px 32px rgba(15, 23, 42, 0.08)`) hanya dipakai pada elemen melayang (drawer, modal, popover tooltip).
- **Struktur Shell:**
  - **Sidebar Kiri (Desktop):** Lebar tetap `248px`, berisi brand logo, grup menu (*Operasional*, *Inventaris & Audit*, *Master Data*) dengan counter badge kecil, serta **Demo Role Switcher** di footer sidebar.
  - **Sticky Topbar:** Tinggi `56px`, menampilkan breadcrumb/judul halaman, pencarian cepat, badge peran aktif, dan status Demo Mode.
  - **Kanvas Konten:** `max-width: 1440px`, padding `24px` (desktop) / `16px` (mobile).

---

## 5. Component Blueprints

1. **Asymmetric KPI Strip:** Kartu pertama (**Rupiah-at-Risk**) dibuat lebih menonjol sebagai jangkar (*anchor card*) dengan aksen kiri coral/teal, breakdown visual *Expired vs Kritis*, dan CTA cepat, diikuti 3 kartu pendukung (*Total Aset Aktif*, *Deadline Retur ≤ 30 Hr*, *Prediksi Deadstock*).
2. **Segmented Proportional Bar:** Batang horizontal setinggi `10px` di atas tabel Expiry Radar yang membagi proporsi batch (`Expired`, `Kritis <6 bln`, `Waspada 6–12 bln`, `Aman >12 bln`). Setiap segmen dapat diklik untuk memfilter tabel.
3. **2D Interactive Shelf Heatmap + Bin Inspector Drawer:**
   - Tab zona di atas grid (`Rak Reguler`, `Kulkas 2–8°C`, `Lemari Khusus`, `Zona Karantina`).
   - Setiap sel menampilkan `Kode Rak` (`A-01`), indikator warna *worst-tier*, jumlah batch, dan bar kapasitas `%`.
   - Klik sel → membuka **Slide-Over Bin Inspector** di sisi kanan yang menampilkan spesifikasi suhu, okupansi, dan daftar batch terurut **FEFO**.
4. **50/50 Split-View AI OCR Receiving Workspace:**
   - Panel kiri (`45%`, latar `#EDF1F5`): pratinjau dokumen faktur dengan kontrol zoom dan **bounding-box highlight** transparan (`emerald` = terverifikasi, `amber` = perlu cek/harga naik). Hover/fokus baris di kanan otomatis menyorot baris terkait di faktur kiri.
   - Panel kanan (`55%`, latar `#FFFFFF`): banner ringkasan ekstraksi, header faktur, tabel multi-input dinamis + **Live Price Spike Badge** (`+15% vs Rp 42.000`), dan tombol `Simpan Penerimaan`.
5. **Live FEFO Allocation Preview Card:** Sebelum menyimpan pengeluaran obat, sisi kanan form menampilkan rincian batch mana yang akan dipotong (`expired_at ASC`), sisa saldo setelah potong, dan daftar batch **Expired** yang terkunci/dilewati.
6. **Feedback States (Empty, Loading, Error, RBAC 403):**
   - **Loading:** Skeleton bar halus pada area kartu/tabel (tanpa layout shift).
   - **Empty:** Ikon SVG netral + 1 kalimat penjelasan + CTA jelas (misal `"Reset Filter"`).
   - **Error:** Pesan spesifik di bawah field terkait + alert banner terarah.
   - **RBAC 403:** Tampilan terkunci yang sopan saat `warehouse_staff` membuka halaman khusus Apoteker (dengan opsi switch role pada Demo Mode).

---

## 6. Responsive Behavior, Motion Principles & Accessibility

- **Breakpoints:**
  - `>= 1280px`: Sidebar tetap `248px`, KPI 4 kolom, Dashboard 62/38 split, OCR 45/55 split-view.
  - `768px – 1279px`: Sidebar collapsible, KPI 2 kolom, Split-View OCR bertumpuk vertikal.
  - `< 768px`: Mobile drawer menu, KPI 1 kolom, tabel dalam wrapper `overflow-x-auto`.
- **Motion:** Durasi cepat `160ms–220ms cubic-bezier(0.2, 0, 0, 1)` hanya untuk respons interaksi pengguna (buka drawer, pindah tab, scan sweep). Tanpa animasi *bounce* pada tabel data. Wajib menghormati `@media (prefers-reduced-motion: reduce)`.
- **Aksesibilitas:** Kontras teks minimal `4.5:1`, focus ring `#0F9D8A` terlihat jelas saat navigasi keyboard, tombol ikon wajib punya `aria-label`, dan notifikasi toast memakai satu container `role="status" aria-live="polite"`.

---

## 7. Explicit Visual Anti-Patterns ("Avoid" List)

- **DILARANG** mewarnai seluruh latar sel/baris dengan warna merah/kuning/hijau pekat (cukup pastel pill + dot, plus tint `<= 4%` khusus baris expired/kritis).
- **DILARANG** menggunakan emoji sebagai ikon UI (selalu gunakan SVG presisi dari Lucide Icons).
- **DILARANG** memakai gradien ungu/pink "AI", efek *neumorphism* berlebih, atau *ALL-CAPS eyebrow* di atas setiap judul.
- **DILARANG** menulis kode warna hex mentah berulang di komponen React—selalu gunakan token semantik `@theme`.
