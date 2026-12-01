<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Pemusnahan Obat — {{ $record->disposal_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; line-height: 1.5; }
        .header { border-bottom: 2px solid #9F1239; padding-bottom: 10px; margin-bottom: 18px; }
        .brand { font-size: 16px; font-weight: bold; color: #0D7A6F; }
        .subbrand { font-size: 10px; color: #64748B; }
        .doc-title { text-align: center; margin: 14px 0 18px; }
        .doc-title h1 { font-size: 15px; margin: 0; text-transform: uppercase; letter-spacing: 0.6px; color: #9F1239; }
        .doc-title p { font-size: 11px; margin: 4px 0 0; color: #475569; }
        .para { margin: 10px 0 14px; text-align: justify; }
        .items-table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .items-table th { background: #FFF1F2; color: #881337; text-align: left; padding: 8px; border: 1px solid #FECDD3; font-size: 10px; }
        .items-table td { padding: 8px; border: 1px solid #E2E8F0; }
        .num { text-align: right; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 10px; }
        .meta-box { background: #F8FAFC; border: 1px solid #CBD5E1; padding: 10px 12px; margin-top: 12px; }
        .signatures { width: 100%; margin-top: 38px; border-collapse: collapse; }
        .signatures td { width: 33%; text-align: center; vertical-align: top; padding: 0 10px; }
        .sig-space { height: 64px; }
        .sig-line { border-top: 1px solid #475569; padding-top: 4px; font-weight: bold; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 9px; color: #94A3B8; border-top: 1px solid #E2E8F0; padding-top: 6px; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">PHARMAWATCH — APOTEK SENTRA MEDIKA</div>
        <div class="subbrand">Sistem Pengendalian Kadaluarsa &amp; Logistik Farmasi · SIA: 503/APOTEK/2026/001 · Jl. Kesehatan Raya No. 48, Jakarta</div>
    </div>

    <div class="doc-title">
        <h1>Berita Acara Pemusnahan Sediaan Farmasi</h1>
        <p>Nomor: <strong class="mono">{{ $record->disposal_number }}</strong></p>
    </div>

    <p class="para">
        Pada hari ini, tanggal <strong>{{ ($record->disposed_at ?? $record->quarantined_at)->format('d M Y') }}</strong>,
        telah dilaksanakan proses {{ $record->status->value === 'disposed' ? 'pemusnahan' : 'karantina pra-pemusnahan' }}
        sediaan farmasi yang telah melewati tanggal kadaluarsa sesuai prosedur pengelolaan limbah farmasi yang berlaku,
        dengan rincian sebagai berikut:
    </p>

    <table class="items-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama Sediaan Farmasi</th>
                <th>No. Batch</th>
                <th>Tanggal ED</th>
                <th class="num">Jumlah</th>
                <th class="num">Nilai Kerugian (HPP)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="mono">{{ $record->batch?->medicine?->sku }}</td>
                <td><strong>{{ $record->batch?->medicine?->name }}</strong></td>
                <td class="mono">{{ $record->batch?->batch_number }}</td>
                <td>{{ $record->batch?->expired_at?->format('d M Y') }}</td>
                <td class="num">{{ $record->quantity }} {{ $record->batch?->medicine?->base_unit }}</td>
                <td class="num"><strong>Rp {{ number_format((float) $record->loss_value, 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="meta-box">
        <strong>Status:</strong> {{ $record->status->label() }}<br>
        <strong>Metode Pemusnahan:</strong> {{ $record->disposal_method ?? 'Menunggu eksekusi pemusnahan' }}<br>
        <strong>Waktu Masuk Karantina:</strong> {{ $record->quarantined_at->format('d M Y, H:i') }} (oleh {{ $record->quarantinist?->name ?? '-' }})<br>
        <strong>Waktu Pemusnahan:</strong> {{ $record->disposed_at?->format('d M Y, H:i') ?? 'Belum dieksekusi' }}<br>
        <strong>Saksi Pemusnahan:</strong> {{ $record->witness_name ?? '-' }} ({{ $record->witness_role ?? '-' }})<br>
        <strong>Catatan:</strong> {{ $record->notes ?? '-' }}
    </div>

    <p class="para">
        Demikian Berita Acara Pemusnahan ini dibuat dengan sebenarnya untuk dipergunakan sebagai dokumen pertanggungjawaban
        audit internal apotek serta pelaporan pengawasan sediaan farmasi.
    </p>

    <table class="signatures">
        <tr>
            <td>
                Petugas Karantina,
                <div class="sig-space"></div>
                <div class="sig-line">{{ $record->quarantinist?->name ?? '-' }}</div>
                <div style="font-size: 9px; color: #64748B;">Staf Gudang / TTK</div>
            </td>
            <td>
                Penanggung Jawab,
                <div class="sig-space"></div>
                <div class="sig-line">{{ $record->approver?->name ?? 'Apoteker Penanggung Jawab' }}</div>
                <div style="font-size: 9px; color: #64748B;">Apoteker (APA)</div>
            </td>
            <td>
                Saksi Pemusnahan,
                <div class="sig-space"></div>
                <div class="sig-line">{{ $record->witness_name ?? '( ............................ )' }}</div>
                <div style="font-size: 9px; color: #64748B;">{{ $record->witness_role ?? 'Saksi' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dicetak otomatis oleh PharmaWatch pada {{ $printedAt }} · Lampiran bukti foto tersimpan aman di penyimpanan privat.
    </div>
</body>
</html>
