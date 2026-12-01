import { Head, router } from '@inertiajs/react';
import { AlertTriangle, LineChart as LineChartIcon, TrendingUp } from 'lucide-react';
import {
    CartesianGrid,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index as priceIntelligenceIndex } from '@/routes/price-intelligence';

interface SupplierPriceEntry {
    supplier_id: number;
    supplier_code: string;
    supplier_name: string;
    unit_price: number;
    invoice_date: string | null;
    batch_number: string;
}

interface ComparisonRow {
    medicine_id: number;
    sku: string;
    medicine_name: string;
    category: string;
    base_unit: string;
    batches_count: number;
    suppliers_count: number;
    lowest_price: number;
    lowest_supplier_code: string;
    highest_price: number;
    highest_supplier_code: string;
    spread_pct: number;
    latest_price: number;
    latest_change_pct: number | null;
    is_latest_spike: boolean;
    suppliers: SupplierPriceEntry[];
}

interface SpikeAlert {
    batch_id: number;
    medicine_id: number;
    sku: string;
    medicine_name: string;
    batch_number: string;
    supplier_name: string;
    supplier_code: string;
    unit_price: number;
    price_change_pct: number;
    invoice_date: string;
}

interface HistoryPoint {
    date: string;
    batch_number: string;
    supplier_code: string;
    supplier_name: string;
    unit_price: number;
    price_change_pct: number | null;
}

interface Props {
    comparisons: ComparisonRow[];
    spikeAlerts: SpikeAlert[];
    selectedMedicineId: number | '';
    historyPoints: HistoryPoint[];
    thresholdPct: number;
}

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

export default function PriceIntelligenceIndex({
    comparisons,
    spikeAlerts,
    selectedMedicineId,
    historyPoints,
    thresholdPct,
}: Props) {
    const selectedMed = comparisons.find(
        (c) => c.medicine_id === selectedMedicineId,
    );

    const selectMedicine = (medicineId: number) => {
        router.get(
            priceIntelligenceIndex.url({ query: { medicine_id: medicineId } }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-6 p-4 md:p-6">
            <Head title="Intelijen Harga Supplier (PBF)" />

            <div>
                <h1 className="text-2xl font-bold tracking-tight text-foreground">
                    Perbandingan Harga Supplier & Tren HPP
                </h1>
                <p className="mt-1 text-sm text-muted-foreground">
                    Analisis selisih harga antar distributor PBF, riwayat harga
                    beli per SKU, dan radar lonjakan harga &gt; {thresholdPct}%.
                </p>
            </div>

            {/* Chart + Spike Alerts */}
            <div className="grid gap-5 xl:grid-cols-12">
                <div className="rounded-[10px] border border-border bg-card p-5 xl:col-span-7">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-3">
                        <div>
                            <div className="flex items-center gap-2">
                                <LineChartIcon className="h-4 w-4 text-primary" />
                                <h2 className="text-base font-semibold text-foreground">
                                    Grafik Histori Harga Beli per Obat
                                </h2>
                            </div>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {selectedMed
                                    ? `${selectedMed.medicine_name} (${selectedMed.sku})`
                                    : 'Pilih SKU pada dropdown atau klik baris tabel di bawah'}
                            </p>
                        </div>

                        <select
                            aria-label="Pilih obat untuk grafik harga"
                            value={selectedMedicineId}
                            onChange={(e) =>
                                e.target.value &&
                                selectMedicine(Number(e.target.value))
                            }
                            className="h-9 min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 text-xs font-medium text-foreground sm:max-w-[280px]"
                        >
                            {comparisons.map((c) => (
                                <option
                                    key={c.medicine_id}
                                    value={c.medicine_id}
                                >
                                    [{c.sku}] {c.medicine_name} (
                                    {c.batches_count} batch)
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="mt-4 h-[260px] w-full">
                        {historyPoints.length === 0 ? (
                            <div className="flex h-full items-center justify-center text-xs text-muted-foreground">
                                Belum ada data histori harga untuk obat ini.
                            </div>
                        ) : (
                            <ResponsiveContainer width="100%" height="100%">
                                <LineChart
                                    data={historyPoints}
                                    margin={{
                                        top: 10,
                                        right: 16,
                                        left: 8,
                                        bottom: 4,
                                    }}
                                >
                                    <CartesianGrid
                                        strokeDasharray="3 3"
                                        vertical={false}
                                        stroke="#E5E9EF"
                                    />
                                    <XAxis
                                        dataKey="date"
                                        tick={{ fontSize: 11, fill: '#64748B' }}
                                        axisLine={false}
                                        tickLine={false}
                                    />
                                    <YAxis
                                        tickFormatter={(v: number) =>
                                            `Rp ${Math.round(v / 1000)}rb`
                                        }
                                        tick={{ fontSize: 11, fill: '#64748B' }}
                                        axisLine={false}
                                        tickLine={false}
                                        width={72}
                                    />
                                    <Tooltip
                                        content={({ active, payload }) => {
                                            if (!active || !payload?.length) {
                                                return null;
                                            }
                                            const p = payload[0]
                                                .payload as HistoryPoint;
                                            return (
                                                <div className="rounded-[8px] border border-border bg-card p-3 text-xs shadow-md">
                                                    <p className="font-semibold text-foreground">
                                                        {p.date} ·{' '}
                                                        {p.supplier_code}
                                                    </p>
                                                    <p className="mt-1 font-bold text-primary tabular-nums">
                                                        {formatRupiah(
                                                            p.unit_price,
                                                        )}
                                                    </p>
                                                    <p className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                                                        Batch {p.batch_number}
                                                    </p>
                                                    {p.price_change_pct !==
                                                        null && (
                                                        <p className="mt-0.5 text-[11px] font-semibold text-anomaly-ink tabular-nums">
                                                            Perubahan:{' '}
                                                            {p.price_change_pct >
                                                            0
                                                                ? `+${p.price_change_pct}%`
                                                                : `${p.price_change_pct}%`}
                                                        </p>
                                                    )}
                                                </div>
                                            );
                                        }}
                                    />
                                    <Line
                                        type="monotone"
                                        dataKey="unit_price"
                                        stroke="#0D7A6F"
                                        strokeWidth={2.5}
                                        dot={{
                                            r: 4,
                                            fill: '#0D7A6F',
                                            strokeWidth: 2,
                                            stroke: '#FFFFFF',
                                        }}
                                        activeDot={{ r: 6 }}
                                    />
                                </LineChart>
                            </ResponsiveContainer>
                        )}
                    </div>
                </div>

                {/* Price Spike Alerts List */}
                <div className="rounded-[10px] border border-border bg-card p-5 xl:col-span-5">
                    <div className="flex items-center gap-2 border-b border-border pb-3">
                        <AlertTriangle className="h-4 w-4 text-anomaly-ink" />
                        <h2 className="text-base font-semibold text-foreground">
                            Riwayat Lonjakan Harga (&gt; {thresholdPct}%)
                        </h2>
                    </div>

                    {spikeAlerts.length === 0 ? (
                        <div className="py-12 text-center text-xs text-muted-foreground">
                            Belum ada anomali kenaikan harga beli di atas{' '}
                            {thresholdPct}%.
                        </div>
                    ) : (
                        <div className="mt-3 divide-y divide-border">
                            {spikeAlerts.map((alert) => (
                                <button
                                    key={alert.batch_id}
                                    type="button"
                                    onClick={() =>
                                        selectMedicine(alert.medicine_id)
                                    }
                                    className="flex w-full items-center justify-between gap-3 py-2.5 text-left transition-colors hover:bg-muted/35"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-xs font-semibold text-foreground">
                                            {alert.medicine_name}
                                        </p>
                                        <p className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                                            {alert.supplier_code} ·{' '}
                                            {alert.batch_number} ·{' '}
                                            {alert.invoice_date}
                                        </p>
                                    </div>
                                    <div className="shrink-0 text-right tabular-nums">
                                        <span className="inline-flex items-center gap-1 rounded-[6px] border border-anomaly-border bg-anomaly-bg px-2 py-0.5 text-[11px] font-bold text-anomaly-ink">
                                            <TrendingUp className="h-3 w-3" />+
                                            {alert.price_change_pct}%
                                        </span>
                                        <div className="mt-0.5 text-xs font-semibold text-foreground">
                                            {formatRupiah(alert.unit_price)}
                                        </div>
                                    </div>
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {/* Supplier Comparison Table */}
            <div className="overflow-hidden rounded-[10px] border border-border bg-card">
                <div className="border-b border-border px-4 py-3">
                    <h2 className="text-sm font-semibold text-foreground">
                        Matriks Perbandingan Harga Antar Supplier (PBF) per SKU
                    </h2>
                </div>
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>Obat & SKU</TableHead>
                                <TableHead>Termurah (PBF)</TableHead>
                                <TableHead>Tertinggi (PBF)</TableHead>
                                <TableHead className="text-right">
                                    Spread Harga
                                </TableHead>
                                <TableHead className="text-right">
                                    Harga Terbaru
                                </TableHead>
                                <TableHead>Daftar Penawaran PBF</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {comparisons.map((row) => (
                                <TableRow
                                    key={row.medicine_id}
                                    onClick={() =>
                                        selectMedicine(row.medicine_id)
                                    }
                                    className={`cursor-pointer ${
                                        row.medicine_id === selectedMedicineId
                                            ? 'bg-primary/5'
                                            : ''
                                    }`}
                                >
                                    <TableCell>
                                        <div className="text-xs font-semibold text-foreground">
                                            {row.medicine_name}
                                        </div>
                                        <div className="font-mono text-[11px] text-muted-foreground">
                                            {row.sku} · {row.batches_count}{' '}
                                            batch
                                        </div>
                                    </TableCell>
                                    <TableCell className="tabular-nums">
                                        <div className="text-xs font-bold text-tier-safe-ink">
                                            {formatRupiah(row.lowest_price)}
                                        </div>
                                        <div className="font-mono text-[11px] text-muted-foreground">
                                            {row.lowest_supplier_code}
                                        </div>
                                    </TableCell>
                                    <TableCell className="tabular-nums">
                                        <div className="text-xs font-semibold text-foreground">
                                            {formatRupiah(row.highest_price)}
                                        </div>
                                        <div className="font-mono text-[11px] text-muted-foreground">
                                            {row.highest_supplier_code}
                                        </div>
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {row.spread_pct > 0 ? (
                                            <span
                                                className={`inline-flex rounded-[6px] border px-2 py-0.5 text-[11px] font-semibold ${
                                                    row.spread_pct >
                                                    thresholdPct
                                                        ? 'border-anomaly-border bg-anomaly-bg text-anomaly-ink'
                                                        : 'border-border bg-muted text-foreground'
                                                }`}
                                            >
                                                {row.spread_pct}%
                                            </span>
                                        ) : (
                                            <span className="text-xs text-muted-foreground">
                                                0%
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        <div className="text-xs font-bold text-foreground">
                                            {formatRupiah(row.latest_price)}
                                        </div>
                                        {row.latest_change_pct !== null && (
                                            <div
                                                className={`text-[11px] font-semibold ${
                                                    row.is_latest_spike
                                                        ? 'text-anomaly-ink'
                                                        : 'text-muted-foreground'
                                                }`}
                                            >
                                                {row.latest_change_pct > 0
                                                    ? `+${row.latest_change_pct}%`
                                                    : `${row.latest_change_pct}%`}
                                            </div>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex flex-wrap gap-1.5">
                                            {row.suppliers.map((s) => (
                                                <span
                                                    key={s.supplier_id}
                                                    className="rounded-[6px] border border-border bg-background px-2 py-0.5 font-mono text-[11px] tabular-nums"
                                                >
                                                    {s.supplier_code}:{' '}
                                                    {formatRupiah(s.unit_price)}
                                                </span>
                                            ))}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </div>
    );
}

PriceIntelligenceIndex.layout = {
    breadcrumbs: [
        {
            title: 'Intelijen Harga PBF',
            href: priceIntelligenceIndex().url,
        },
    ],
};
