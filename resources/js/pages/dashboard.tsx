import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    ArrowUpFromLine,
    Clock,
    FilePlus2,
    Package,
    ShieldAlert,
    TrendingDown,
} from 'lucide-react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    ShelfHeatmapPanel,
    type ShelfZoneGroup,
} from '@/components/shelf-heatmap-panel';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index as dispensingIndex } from '@/routes/dispensing';
import { index as expiryRadarIndex } from '@/routes/expiry-radar';
import { create as receivingCreate } from '@/routes/receiving';

interface ExpiryCliffPoint {
    month_key: string;
    label: string;
    value: number;
    batch_count: number;
    qty: number;
    tier: 'expired' | 'critical' | 'warning' | 'safe';
}

interface UrgentActionItem {
    batch_id: number;
    sku: string;
    medicine_name: string;
    batch_number: string;
    location_code: string;
    current_qty: number;
    base_unit: string;
    expired_at_formatted: string;
    days_until_expiry: number;
    expiry_tier: 'expired' | 'critical' | 'warning' | 'safe';
    stock_value: number;
    action_badge: string;
    action_hint: string;
}

interface Props {
    metrics: {
        kpis: {
            rupiah_at_risk: number;
            expired_value: number;
            expired_count: number;
            critical_value: number;
            critical_count: number;
            total_asset_value: number;
            total_active_batches: number;
            total_active_units: number;
            active_sku_count: number;
            return_urgent_count: number;
            return_urgent_value: number;
            deadstock_count: number;
            deadstock_waste_value: number;
            deadstock_waste_qty: number;
        };
        expiry_cliff: ExpiryCliffPoint[];
        urgent_actions: UrgentActionItem[];
        tier_distribution: Record<
            'expired' | 'critical' | 'warning' | 'safe',
            { count: number; value: number }
        >;
    };
    heatmap: {
        zones: ShelfZoneGroup[];
        summary: {
            total_bins: number;
            occupied_bins: number;
            at_risk_bins: number;
        };
    };
}

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function formatCompactRupiah(value: number): string {
    if (value >= 1_000_000) {
        return `Rp ${(value / 1_000_000).toFixed(1)} jt`;
    }
    if (value >= 1_000) {
        return `Rp ${Math.round(value / 1_000)} rb`;
    }
    return `Rp ${value}`;
}

const CLIFF_COLORS: Record<ExpiryCliffPoint['tier'], string> = {
    expired: '#9F1239',
    critical: '#C2410C',
    warning: '#B45309',
    safe: '#0D7A6F',
};

const URGENT_BADGE_CLASS: Record<UrgentActionItem['expiry_tier'], string> = {
    expired:
        'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink',
    critical:
        'border-tier-critical-border bg-tier-critical-bg text-tier-critical-ink',
    warning:
        'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink',
    safe: 'border-anomaly-border bg-anomaly-bg text-anomaly-ink',
};

export default function Dashboard({ metrics, heatmap }: Props) {
    const { kpis, expiry_cliff, urgent_actions } = metrics;

    const handleCliffClick = (point: ExpiryCliffPoint) => {
        if (!point?.month_key) return;
        router.get(
            expiryRadarIndex.url({ query: { month: point.month_key } }),
        );
    };

    const expiredSharePct =
        kpis.rupiah_at_risk > 0
            ? Math.min(
                  100,
                  Math.round((kpis.expired_value / kpis.rupiah_at_risk) * 100),
              )
            : 0;

    return (
        <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-6 p-4 md:p-6">
            <Head title="Command Center Inventaris" />

            {/* Top Page Header + Quick Actions */}
            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">
                        Command Center Inventaris
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Ringkasan risiko kadaluarsa, proyeksi Expiry Cliff 12
                        bulan, dan peta kondisi rak 2D secara real-time.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Button asChild variant="outline" size="sm">
                        <Link href={dispensingIndex.url()}>
                            <ArrowUpFromLine className="mr-1.5 h-4 w-4" />
                            Pengeluaran FEFO
                        </Link>
                    </Button>
                    <Button asChild size="sm">
                        <Link href={receivingCreate.url()}>
                            <FilePlus2 className="mr-1.5 h-4 w-4" />
                            Terima Barang / AI OCR
                        </Link>
                    </Button>
                </div>
            </div>

            {/* Asymmetric 4-Card KPI Strip */}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-12">
                {/* Anchor Card: Rupiah-at-Risk (Wider on XL: 4 cols) */}
                <div className="flex flex-col justify-between rounded-[10px] border border-border border-l-4 border-l-tier-critical-ink bg-card p-5 xl:col-span-4">
                    <div>
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                            <span>Rupiah-at-Risk (&le; 180 Hari)</span>
                            <ShieldAlert className="h-4 w-4 text-tier-critical-ink" />
                        </div>
                        <div className="mt-2 text-3xl font-bold tracking-tight text-foreground tabular-nums">
                            {formatRupiah(kpis.rupiah_at_risk)}
                        </div>
                        {/* Mini breakdown bar: Expired vs Critical */}
                        <div className="mt-3 flex h-1.5 w-full overflow-hidden rounded-[4px] bg-tier-critical-bg">
                            <div
                                style={{ width: `${expiredSharePct}%` }}
                                className="h-full bg-tier-expired-ink"
                            />
                            <div
                                style={{ width: `${100 - expiredSharePct}%` }}
                                className="h-full bg-tier-critical-ink"
                            />
                        </div>
                        <div className="mt-2 flex flex-wrap justify-between gap-1 text-[11px] text-muted-foreground tabular-nums">
                            <span>
                                Expired ({kpis.expired_count}):{' '}
                                <strong className="text-tier-expired-ink">
                                    {formatCompactRupiah(kpis.expired_value)}
                                </strong>
                            </span>
                            <span>
                                Kritis ({kpis.critical_count}):{' '}
                                <strong className="text-tier-critical-ink">
                                    {formatCompactRupiah(kpis.critical_value)}
                                </strong>
                            </span>
                        </div>
                    </div>
                    <div className="mt-3 border-t border-border pt-2.5">
                        <Link
                            href={expiryRadarIndex.url({
                                query: { tier: 'critical' },
                            })}
                            className="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                        >
                            Tinjau di Expiry Radar
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>

                {/* Support KPI 2: Total Aset Aktif */}
                <div className="flex flex-col justify-between rounded-[10px] border border-border bg-card p-5 xl:col-span-3">
                    <div>
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                            <span>Total Aset Aktif</span>
                            <Package className="h-4 w-4 text-primary" />
                        </div>
                        <div className="mt-2 text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {formatRupiah(kpis.total_asset_value)}
                        </div>
                        <p className="mt-2 text-xs text-muted-foreground tabular-nums">
                            {kpis.total_active_batches} batch ·{' '}
                            {kpis.total_active_units.toLocaleString('id-ID')}{' '}
                            unit lintas {kpis.active_sku_count} SKU aktif
                        </p>
                    </div>
                    <div className="mt-3 border-t border-border pt-2.5 text-xs text-muted-foreground">
                        Valuasi HPP batch aktif & karantina
                    </div>
                </div>

                {/* Support KPI 3: Deadline Retur Terdekat */}
                <Link
                    href={expiryRadarIndex.url({
                        query: { return_window: 'urgent' },
                    })}
                    className="group flex flex-col justify-between rounded-[10px] border border-border bg-card p-5 transition-colors hover:border-tier-warning-border xl:col-span-2"
                >
                    <div>
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                            <span>Deadline Retur</span>
                            <Clock className="h-4 w-4 text-tier-warning-ink" />
                        </div>
                        <div className="mt-2 text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {kpis.return_urgent_count}{' '}
                            <span className="text-sm font-medium text-muted-foreground">
                                batch
                            </span>
                        </div>
                        <p className="mt-1.5 text-xs font-medium text-tier-warning-ink tabular-nums">
                            {formatCompactRupiah(kpis.return_urgent_value)}
                        </p>
                    </div>
                    <div className="mt-3 border-t border-border pt-2.5 text-xs font-medium text-muted-foreground group-hover:text-primary">
                        Batas &le; 30 hari &rarr;
                    </div>
                </Link>

                {/* Support KPI 4: Prediksi Deadstock */}
                <Link
                    href={expiryRadarIndex.url({ query: { deadstock: 1 } })}
                    className="group flex flex-col justify-between rounded-[10px] border border-border bg-card p-5 transition-colors hover:border-anomaly-border xl:col-span-3"
                >
                    <div>
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                            <span>Prediksi Deadstock</span>
                            <TrendingDown className="h-4 w-4 text-anomaly-ink" />
                        </div>
                        <div className="mt-2 text-2xl font-bold tracking-tight text-anomaly-ink tabular-nums">
                            {kpis.deadstock_count}{' '}
                            <span className="text-sm font-medium text-muted-foreground">
                                batch
                            </span>
                        </div>
                        <p className="mt-1.5 text-xs text-muted-foreground tabular-nums">
                            Potensi sisa {kpis.deadstock_waste_qty} unit (
                            {formatRupiah(kpis.deadstock_waste_value)})
                        </p>
                    </div>
                    <div className="mt-3 border-t border-border pt-2.5 text-xs font-medium text-muted-foreground group-hover:text-primary">
                        Filter batch slow-moving &rarr;
                    </div>
                </Link>
            </div>

            {/* 62/38 Split Row: Expiry Cliff Chart + Urgent Action Queue */}
            <div className="grid gap-5 xl:grid-cols-12">
                {/* Left: 12-Month Expiry Cliff */}
                <div className="rounded-[10px] border border-border bg-card p-5 xl:col-span-7">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                        <div>
                            <h2 className="text-base font-semibold text-foreground">
                                Expiry Cliff 12 Bulan ke Depan
                            </h2>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                Nominal Rupiah batch yang jatuh tempo tiap bulan
                                — klik batang grafik untuk memfilter Expiry
                                Radar.
                            </p>
                        </div>
                    </div>

                    <div className="mt-4 h-[290px] w-full">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart
                                data={expiry_cliff}
                                margin={{
                                    top: 8,
                                    right: 12,
                                    left: 4,
                                    bottom: 4,
                                }}
                            >
                                <CartesianGrid
                                    strokeDasharray="3 3"
                                    vertical={false}
                                    stroke="#E5E9EF"
                                />
                                <XAxis
                                    dataKey="label"
                                    tick={{ fontSize: 11, fill: '#64748B' }}
                                    axisLine={false}
                                    tickLine={false}
                                />
                                <YAxis
                                    tickFormatter={(val: number) =>
                                        formatCompactRupiah(val)
                                    }
                                    tick={{ fontSize: 11, fill: '#64748B' }}
                                    axisLine={false}
                                    tickLine={false}
                                    width={72}
                                />
                                <Tooltip
                                    cursor={{ fill: 'rgba(13, 122, 111, 0.06)' }}
                                    content={({ active, payload }) => {
                                        if (!active || !payload?.length) {
                                            return null;
                                        }
                                        const point = payload[0]
                                            .payload as ExpiryCliffPoint;
                                        return (
                                            <div className="rounded-[8px] border border-border bg-card p-3 text-xs shadow-md">
                                                <p className="font-semibold text-foreground">
                                                    {point.label} (
                                                    {point.month_key})
                                                </p>
                                                <p className="mt-1 font-bold text-primary tabular-nums">
                                                    {formatRupiah(point.value)}
                                                </p>
                                                <p className="mt-0.5 text-muted-foreground tabular-nums">
                                                    {point.batch_count} batch ·{' '}
                                                    {point.qty} unit
                                                </p>
                                                <p className="mt-1 text-[10px] font-medium text-primary">
                                                    Klik bar untuk filter radar
                                                </p>
                                            </div>
                                        );
                                    }}
                                />
                                <Bar
                                    dataKey="value"
                                    radius={[6, 6, 0, 0]}
                                    className="cursor-pointer"
                                    onClick={(data) => {
                                        const payload =
                                            data?.payload as ExpiryCliffPoint;
                                        if (payload) handleCliffClick(payload);
                                    }}
                                >
                                    {expiry_cliff.map((entry) => (
                                        <Cell
                                            key={entry.month_key}
                                            fill={
                                                entry.value > 0
                                                    ? CLIFF_COLORS[entry.tier]
                                                    : '#E2E8F0'
                                            }
                                        />
                                    ))}
                                </Bar>
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </div>

                {/* Right: Urgent Action Queue */}
                <div className="flex flex-col rounded-[10px] border border-border bg-card p-5 xl:col-span-5">
                    <div className="flex items-center justify-between border-b border-border pb-3">
                        <div className="flex items-center gap-2">
                            <AlertTriangle className="h-4 w-4 text-tier-critical-ink" />
                            <h2 className="text-base font-semibold text-foreground">
                                Antrean Tindakan Mendesak
                            </h2>
                        </div>
                        <Link
                            href={expiryRadarIndex.url()}
                            className="text-xs font-semibold text-primary hover:underline"
                        >
                            Lihat semua
                        </Link>
                    </div>

                    {urgent_actions.length === 0 ? (
                        <div className="flex flex-1 items-center justify-center py-10 text-xs text-muted-foreground">
                            Semua batch berada dalam kondisi aman.
                        </div>
                    ) : (
                        <div className="mt-3 flex flex-col divide-y divide-border">
                            {urgent_actions.map((item) => (
                                <Link
                                    key={item.batch_id}
                                    href={expiryRadarIndex.url({
                                        query: { search: item.batch_number },
                                    })}
                                    className="flex items-start justify-between gap-3 py-2.5 transition-colors hover:bg-muted/35"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-xs font-semibold text-foreground">
                                            {item.medicine_name}
                                        </p>
                                        <p className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                                            {item.batch_number} · Rak{' '}
                                            {item.location_code} ·{' '}
                                            {item.current_qty} {item.base_unit}
                                        </p>
                                        <p className="mt-0.5 text-[11px] text-muted-foreground">
                                            {item.action_hint}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 flex-col items-end gap-1">
                                        <span
                                            className={`rounded-[6px] border px-1.5 py-0.5 text-[10px] font-semibold ${URGENT_BADGE_CLASS[item.expiry_tier]}`}
                                        >
                                            {item.action_badge}
                                        </span>
                                        <span className="text-xs font-semibold text-foreground tabular-nums">
                                            {formatCompactRupiah(
                                                item.stock_value,
                                            )}
                                        </span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {/* 2D Interactive Shelf Heatmap + Bin Inspector Drawer */}
            <ShelfHeatmapPanel
                zones={heatmap.zones}
                summary={heatmap.summary}
            />
        </div>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Command Center', href: dashboard().url }],
};
