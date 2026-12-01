<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Retur PBF — {{ $return->return_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; line-height: 1.5; }
        .header { border-bottom: 2px solid #0D7A6F; padding-bottom: 10px; margin-bottom: 18px; }
        .brand { font-size: 16px; font-weight: bold; color: #0D7A6F; letter-spacing: 0.4px; }
        .subbrand { font-size: 10px; color: #64748B; }
        .doc-title { text-align: center; margin: 14px 0 18px; }
        .doc-title h1 { font-size: 15px; margin: 0; text-transform: uppercase; letter-spacing: 0.8px; color: #0F172A; }
        .doc-title p { font-size: 11px; margin: 4px 0 0; color: #475569; }
        .meta-table { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .meta-table td { padding: 4px 6px; vertical-align: top; }
        .meta-label { width: 130px; color: #64748B; font-weight: bold; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .items-table th { background: #F1F5F9; color: #334155; text-align: left; padding: 8px; border: 1px solid #CBD5E1; font-size: 10px; }
        .items-table td { padding: 8px; border: 1px solid #CBD5E1; }
        .num { text-align: right; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 10px; }
        .summary-box { margin-top: 14px; padding: 10px 12px; background: #F0FDF9; border: 1px solid #99F6E4; }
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
        <h1>Nota Retur Obat ke Distributor (PBF)</h1>
        <p>Nomor Dokumen: <strong class="mono">{{ $return->return_number }}</strong></p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Tujuan PBF</td>
            <td>: <strong>{{ $return->supplier?->name }}</strong> ({{ $return->supplier?->code }})</td>
            <td class="meta-label">Status Dokumen</td>
            <td>: <strong>{{ $return->status->label() }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Kontak PBF</td>
            <td>: {{ $return->supplier?->contact_person ?? '-' }} · {{ $return->supplier?->phone ?? '-' }}</td>
            <td class="meta-label">Tanggal Pengajuan</td>
            <td>: {{ $return->created_at?->format('d M Y, H:i') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Jendela Retur PBF</td>
            <td>: {{ $return->supplier?->return_window_days ?? 0 }} hari sebelum ED</td>
            <td class="meta-label">Tanggal Approval</td>
            <td>: {{ $return->approved_at?->format('d M Y, H:i') ?? 'Menunggu Approval' }}</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama Obat</th>
                <th>No. Batch</th>
                <th>Tanggal ED</th>
                <th class="num">Qty Retur</th>
                <th class="num">Harga Satuan</th>
                <th class="num">Estimasi Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="mono">{{ $return->batch?->medicine?->sku }}</td>
                <td><strong>{{ $return->batch?->medicine?->name }}</strong></td>
                <td class="mono">{{ $return->batch?->batch_number }}</td>
                <td>{{ $return->batch?->expired_at?->format('d M Y') }}</td>
                <td class="num">{{ $return->quantity }} {{ $return->batch?->medicine?->base_unit }}</td>
                <td class="num">Rp {{ number_format((float) $return->batch?->unit_price, 0, ',', '.') }}</td>
                <td class="num"><strong>Rp {{ number_format((float) $return->estimated_value, 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="summary-box">
        <strong>Alasan Retur:</strong> {{ $return->reason }}<br>
        <strong>Total Nilai Aset Diselamatkan:</strong> Rp {{ number_format((float) $return->estimated_value, 0, ',', '.') }}
    </div>

    <table class="signatures">
        <tr>
            <td>
                Diajukan Oleh,
                <div class="sig-space"></div>
                <div class="sig-line">{{ $return->requester?->name ?? 'Staf Gudang' }}</div>
                <div style="font-size: 9px; color: #64748B;">Petugas Gudang Farmasi</div>
            </td>
            <td>
                Disetujui Oleh,
                <div class="sig-space"></div>
                <div class="sig-line">{{ $return->approver?->name ?? 'Apoteker Penanggung Jawab' }}</div>
                <div style="font-size: 9px; color: #64748B;">Apoteker Penanggung Jawab (APA)</div>
            </td>
            <td>
                Diterima Oleh PBF,
                <div class="sig-space"></div>
                <div class="sig-line">( .................................... )</div>
                <div style="font-size: 9px; color: #64748B;">Perwakilan {{ $return->supplier?->code }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dicetak otomatis oleh PharmaWatch pada {{ $printedAt }} · Dokumen sah audit logistik farmasi.
    </div>
</body>
</html>
