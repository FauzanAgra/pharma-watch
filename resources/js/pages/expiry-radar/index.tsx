import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Calendar,
    Clock,
    Download,
    List,
    Lock,
    MapPin,
    PackageX,
    RotateCcw,
    Search,
    ShieldAlert,
    TrendingDown,
    Undo2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import {
    ExpiryCalendarView,
    type CalendarDayBucket,
} from '@/components/expiry-calendar-view';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    exportMethod as expiryRadarExport,
    index as expiryRadarIndex,
} from '@/routes/expiry-radar';
import { index as returnsIndex } from '@/routes/returns';

type ExpiryTierKey = 'expired' | 'critical' | 'warning' | 'safe';

interface DeadstockMetrics {
    avg_daily_burn: number;
    total_90d_out: number;
    cumulative_earlier_stock: number;
    projected_demand_until_ed: number;
    available_demand_for_batch: number;
    projected_waste_qty: number;
    projected_waste_value: number;
    is_zero_movement_30d: boolean;
    is_deadstock_risk: boolean;
    reason: string | null;
}

interface RadarBatchRow {
    id: number;
    medicine_id: number;
    sku: string;
    medicine_name: string;
    category: string;
    base_unit: string;
    batch_number: string;
    supplier_name: string;
    supplier_code: string;
    return_window_days: number;
    location_id: number;
    location_code: string;
    location_name: string;
    zone: string;
    zone_label: string;
    status: string;
    status_label: string;
    expired_at: string;
    expired_at_formatted: string;
    expiry_month: string;
    days_until_expiry: number;
    expiry_tier: ExpiryTierKey;
    expiry_tier_label: string;
    initial_qty: number;
    current_qty: number;
    stock_pct: number;
    unit_price: number;
    stock_value: number;
    is_at_risk: boolean;
    is_expired_locked: boolean;
    return_deadline: string | null;
    return_deadline_formatted: string | null;
    days_to_return_deadline: number | null;
    is_return_eligible: boolean;
    is_return_urgent: boolean;
    is_return_missed: boolean;
    deadstock: DeadstockMetrics;
}

interface TierBucket {
    count: number;
    value: number;
    qty: number;
}

interface Props {
    batches: RadarBatchRow[];
    calendarDays: CalendarDayBucket[];
    summary: {
        total_batches: number;
        filtered_batches: number;
        rupiah_at_risk: number;
        deadstock_count: number;
        deadstock_waste_value: number;
        return_urgent_count: number;
        tiers: Record<ExpiryTierKey, TierBucket>;
    };
    zones: Array<{ value: string; label: string }>;
    activeLocation: { id: number; code: string; name: string } | null;
    filters: {
        tier: string;
        search: string;
        month: string;
        zone: string;
        deadstock: boolean;
        return_window: string;
        location_id: number | '';
    };
}

const TIER_META: Array<{
    key: ExpiryTierKey;
    label: string;
    shortLabel: string;
    barClass: string;
    pillClass: string;
    dotClass: string;
    rowTint: string;
}> = [
    {
        key: 'expired',
        label: 'Expired (Terkunci)',
        shortLabel: 'Expired',
        barClass: 'bg-tier-expired-ink',
        pillClass:
            'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink',
        dotClass: 'bg-tier-expired-ink',
        rowTint: 'bg-tier-expired-bg/35',
    },
    {
        key: 'critical',
        label: 'Kritis (< 6 Bln)',
        shortLabel: 'Kritis',
        barClass: 'bg-tier-critical-ink',
        pillClass:
            'border-tier-critical-border bg-tier-critical-bg text-tier-critical-ink',
        dotClass: 'bg-tier-critical-ink',
        rowTint: 'bg-tier-critical-bg/25',
    },
    {
        key: 'warning',
        label: 'Waspada (6–12 Bln)',
        shortLabel: 'Waspada',
        barClass: 'bg-tier-warning-ink',
        pillClass:
            'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink',
        dotClass: 'bg-tier-warning-ink',
        rowTint: '',
    },
    {
        key: 'safe',
        label: 'Aman (> 12 Bln)',
        shortLabel: 'Aman',
        barClass: 'bg-tier-safe-ink',
        pillClass:
            'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink',
        dotClass: 'bg-tier-safe-ink',
        rowTint: '',
    },
];

const TIER_MAP = Object.fromEntries(
    TIER_META.map((item) => [item.key, item]),
) as Record<ExpiryTierKey, (typeof TIER_META)[number]>;

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function formatExpiryCountdown(days: number): string {
    if (days === 0) {
        return 'Kadaluarsa hari ini';
    }
    if (days < 0) {
        return `Lewat ${Math.abs(days)} hari`;
    }
    if (days <= 60) {
        return `${days} hari lagi`;
    }
    const months = Math.floor(days / 30);
    const remDays = days % 30;
    return remDays > 0 ? `${months} bln ${remDays} hr` : `${months} bln`;
}

export default function ExpiryRadarIndex({
    batches,
    calendarDays,
    summary,
    zones,
    activeLocation,
    filters,
}: Props) {
    const [searchText, setSearchText] = useState(filters.search);
    const [viewMode, setViewMode] = useState<'list' | 'calendar'>('list');

    const applyFilters = (patch: Partial<Props['filters']>) => {
        const next = {
            tier: filters.tier,
            search: searchText,
            month: filters.month,
            zone: filters.zone,
            deadstock: filters.deadstock,
            return_window: filters.return_window,
            location_id: filters.location_id,
            ...patch,
        };

        const query: Record<string, string | number> = {};
        if (next.tier && next.tier !== 'all') query.tier = next.tier;
        if (next.search.trim() !== '') query.search = next.search.trim();
        if (next.month !== '') query.month = next.month;
        if (next.zone && next.zone !== 'all') query.zone = next.zone;
        if (next.deadstock) query.deadstock = 1;
        if (next.return_window && next.return_window !== 'all') {
            query.return_window = next.return_window;
        }
        if (next.location_id !== '') query.location_id = next.location_id;

        router.get(expiryRadarIndex.url({ query }), {}, {
            preserveState: true,
            replace: true,
        });
    };

    const resetAllFilters = () => {
        setSearchText('');
        router.get(expiryRadarIndex.url(), {}, {
            preserveState: true,
            replace: true,
        });
    };

    const hasActiveFilter =
        (filters.tier !== '' && filters.tier !== 'all') ||
        filters.search !== '' ||
        filters.month !== '' ||
        (filters.zone !== '' && filters.zone !== 'all') ||
        filters.deadstock ||
        (filters.return_window !== '' && filters.return_window !== 'all') ||
        filters.location_id !== '';

    const totalForBar = Math.max(1, summary.total_batches);

    return (
        <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-5 p-4 md:p-6">
            <Head title="Expiry Radar & Deadstock Intelligence" />

            {/* Header */}
            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">
                        Expiry Radar & Deadstock Intelligence
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Pemantauan 3+1 tier kadaluarsa, countdown batas retur
                        PBF, dan proyeksi sisa stok terbuang berbasis burn rate
                        90 hari.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <div className="inline-flex rounded-[8px] border border-border bg-card p-0.5">
                        <button
                            type="button"
                            onClick={() => setViewMode('list')}
                            className={`inline-flex items-center gap-1.5 rounded-[6px] px-2.5 py-1 text-xs font-semibold transition-colors ${
                                viewMode === 'list'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            }`}
                        >
                            <List className="h-3.5 w-3.5" />
                            Daftar Batch ({summary.filtered_batches})
                        </button>
                        <button
                            type="button"
                            onClick={() => setViewMode('calendar')}
                            className={`inline-flex items-center gap-1.5 rounded-[6px] px-2.5 py-1 text-xs font-semibold transition-colors ${
                                viewMode === 'calendar'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            }`}
                        >
                            <Calendar className="h-3.5 w-3.5" />
                            Kalender Kadaluarsa
                        </button>
                    </div>
                    <Button asChild variant="outline" size="sm">
                        <a
                            href={expiryRadarExport.url({
                                query:
                                    filters.tier && filters.tier !== 'all'
                                        ? { tier: filters.tier }
                                        : {},
                            })}
                        >
                            <Download className="mr-1.5 h-3.5 w-3.5" />
                            Export CSV
                        </a>
                    </Button>
                </div>
            </div>

            {/* 4-Card Summary Strip (Asymmetric Anchor) */}
            <div className="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                <div className="rounded-[10px] border border-border border-l-4 border-l-tier-critical-ink bg-card p-4">
                    <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                        <span>Rupiah-at-Risk (&le; 180 Hari)</span>
                        <ShieldAlert className="h-4 w-4 text-tier-critical-ink" />
                    </div>
                    <div className="mt-2 text-2xl font-bold tracking-tight text-foreground tabular-nums">
                        {formatRupiah(summary.rupiah_at_risk)}
                    </div>
                    <p className="mt-1.5 text-xs text-muted-foreground tabular-nums">
                        {summary.tiers.expired.count} batch expired (
                        {formatRupiah(summary.tiers.expired.value)}) ·{' '}
                        {summary.tiers.critical.count} kritis
                    </p>
                </div>

                <button
                    type="button"
                    onClick={() =>
                        applyFilters({
                            tier:
                                filters.tier === 'expired' ? 'all' : 'expired',
                        })
                    }
                    className={`rounded-[10px] border bg-card p-4 text-left transition-colors hover:border-tier-expired-border ${
                        filters.tier === 'expired'
                            ? 'border-tier-expired-ink ring-1 ring-tier-expired-ink/30'
                            : 'border-border'
                    }`}
                >
                    <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                        <span>Batch Expired Terkunci</span>
                        <Lock className="h-4 w-4 text-tier-expired-ink" />
                    </div>
                    <div className="mt-2 text-2xl font-bold tracking-tight text-tier-expired-ink tabular-nums">
                        {summary.tiers.expired.count}{' '}
                        <span className="text-sm font-medium text-muted-foreground">
                            batch
                        </span>
                    </div>
                    <p className="mt-1.5 text-xs text-muted-foreground tabular-nums">
                        {summary.tiers.expired.qty} unit terkunci otomatis dari
                        FEFO
                    </p>
                </button>

                <button
                    type="button"
                    onClick={() =>
                        applyFilters({
                            return_window:
                                filters.return_window === 'urgent'
                                    ? 'all'
                                    : 'urgent',
                        })
                    }
                    className={`rounded-[10px] border bg-card p-4 text-left transition-colors hover:border-tier-warning-border ${
                        filters.return_window === 'urgent'
                            ? 'border-tier-warning-ink ring-1 ring-tier-warning-ink/30'
                            : 'border-border'
                    }`}
                >
                    <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                        <span>Deadline Retur PBF (&le; 30 Hr)</span>
                        <Clock className="h-4 w-4 text-tier-warning-ink" />
                    </div>
                    <div className="mt-2 text-2xl font-bold tracking-tight text-foreground tabular-nums">
                        {summary.return_urgent_count}{' '}
                        <span className="text-sm font-medium text-muted-foreground">
                            batch
                        </span>
                    </div>
                    <p className="mt-1.5 text-xs text-muted-foreground">
                        Segera ajukan retur sebelum jendela PBF tertutup
                    </p>
                </button>

                <button
                    type="button"
                    onClick={() =>
                        applyFilters({ deadstock: !filters.deadstock })
                    }
                    className={`rounded-[10px] border bg-card p-4 text-left transition-colors hover:border-anomaly-border ${
                        filters.deadstock
                            ? 'border-anomaly-ink ring-1 ring-anomaly-ink/30'
                            : 'border-border'
                    }`}
                >
                    <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                        <span>Risiko Deadstock / Slow-Moving</span>
                        <TrendingDown className="h-4 w-4 text-anomaly-ink" />
                    </div>
                    <div className="mt-2 text-2xl font-bold tracking-tight text-anomaly-ink tabular-nums">
                        {summary.deadstock_count}{' '}
                        <span className="text-sm font-medium text-muted-foreground">
                            batch
                        </span>
                    </div>
                    <p className="mt-1.5 text-xs text-muted-foreground tabular-nums">
                        Proyeksi terbuang{' '}
                        {formatRupiah(summary.deadstock_waste_value)}
                    </p>
                </button>
            </div>

            {/* Interactive Segmented Proportional Bar */}
            <div className="rounded-[10px] border border-border bg-card p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <span className="text-sm font-semibold text-foreground">
                        Distribusi 4-Tier Kadaluarsa (Klik segmen untuk filter)
                    </span>
                    {filters.tier !== 'all' && filters.tier !== '' && (
                        <button
                            type="button"
                            onClick={() => applyFilters({ tier: 'all' })}
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            Tampilkan semua tier
                        </button>
                    )}
                </div>

                {/* 10px Proportional Bar */}
                <div className="mt-3 flex h-2.5 w-full overflow-hidden rounded-[4px] bg-muted">
                    {TIER_META.map((tier) => {
                        const bucket = summary.tiers[tier.key];
                        if (bucket.count === 0) return null;
                        const pct = (bucket.count / totalForBar) * 100;
                        const isSelected = filters.tier === tier.key;
                        const isDimmed =
                            filters.tier !== 'all' &&
                            filters.tier !== '' &&
                            !isSelected;

                        return (
                            <button
                                key={tier.key}
                                type="button"
                                style={{ width: `${pct}%` }}
                                title={`${tier.label}: ${bucket.count} batch (${formatRupiah(bucket.value)})`}
                                aria-label={`Filter tier ${tier.label}`}
                                onClick={() =>
                                    applyFilters({
                                        tier: isSelected ? 'all' : tier.key,
                                    })
                                }
                                className={`h-full transition-opacity ${tier.barClass} ${
                                    isDimmed
                                        ? 'opacity-25 hover:opacity-60'
                                        : 'opacity-95 hover:opacity-100'
                                }`}
                            />
                        );
                    })}
                </div>

                {/* Interactive Legend Pills */}
                <div className="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    {TIER_META.map((tier) => {
                        const bucket = summary.tiers[tier.key];
                        const isSelected = filters.tier === tier.key;

                        return (
                            <button
                                key={tier.key}
                                type="button"
                                onClick={() =>
                                    applyFilters({
                                        tier: isSelected ? 'all' : tier.key,
                                    })
                                }
                                className={`flex items-center justify-between rounded-[8px] border px-3 py-2 text-left text-xs transition-colors ${
                                    isSelected
                                        ? `${tier.pillClass} font-semibold`
                                        : 'border-border bg-background hover:bg-muted/50'
                                }`}
                            >
                                <span className="flex items-center gap-2 font-medium">
                                    <span
                                        className={`h-2 w-2 rounded-full ${tier.dotClass}`}
                                    />
                                    {tier.label}
                                </span>
                                <span className="font-semibold tabular-nums">
                                    {bucket.count} ·{' '}
                                    {formatRupiah(bucket.value)}
                                </span>
                            </button>
                        );
                    })}
                </div>
            </div>

            {/* Filter Toolbar */}
            <div className="flex flex-col gap-3 rounded-[10px] border border-border bg-card p-3.5 lg:flex-row lg:items-center lg:justify-between">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilters({ search: searchText });
                    }}
                    className="flex flex-1 flex-wrap items-center gap-2"
                >
                    <div className="relative min-w-[240px] flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={searchText}
                            onChange={(e) => setSearchText(e.target.value)}
                            placeholder="Cari SKU, nama obat, no. batch, supplier, atau rak..."
                            className="pl-9"
                        />
                    </div>
                    <Button type="submit" variant="secondary" size="sm">
                        Cari
                    </Button>

                    <select
                        aria-label="Filter zona rak"
                        value={filters.zone}
                        onChange={(e) => applyFilters({ zone: e.target.value })}
                        className="h-9 min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 text-sm text-foreground focus:ring-2 focus:ring-ring focus:outline-none"
                    >
                        <option value="all">Semua Zona Rak</option>
                        {zones.map((z) => (
                            <option key={z.value} value={z.value}>
                                {z.label}
                            </option>
                        ))}
                    </select>

                    <Button
                        type="button"
                        size="sm"
                        variant={filters.deadstock ? 'default' : 'outline'}
                        onClick={() =>
                            applyFilters({ deadstock: !filters.deadstock })
                        }
                    >
                        <TrendingDown className="mr-1.5 h-3.5 w-3.5" />
                        Deadstock
                    </Button>

                    <Button
                        type="button"
                        size="sm"
                        variant={
                            filters.return_window === 'urgent'
                                ? 'default'
                                : 'outline'
                        }
                        onClick={() =>
                            applyFilters({
                                return_window:
                                    filters.return_window === 'urgent'
                                        ? 'all'
                                        : 'urgent',
                            })
                        }
                    >
                        <Clock className="mr-1.5 h-3.5 w-3.5" />
                        Retur &le; 30 Hr
                    </Button>
                </form>

                {hasActiveFilter && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={resetAllFilters}
                        className="self-start text-muted-foreground lg:self-auto"
                    >
                        <RotateCcw className="mr-1.5 h-3.5 w-3.5" />
                        Reset Filter
                    </Button>
                )}
            </div>

            {/* Active Deep-Link Chips (Month from Expiry Cliff / Location from Shelf Inspector) */}
            {(filters.month !== '' || activeLocation !== null) && (
                <div className="flex flex-wrap items-center gap-2 text-xs">
                    {filters.month !== '' && (
                        <span className="inline-flex items-center gap-1.5 rounded-[6px] border border-primary/30 bg-primary/10 px-2.5 py-1 font-medium text-primary">
                            <Calendar className="h-3.5 w-3.5" />
                            Bulan ED: {filters.month}
                            <button
                                type="button"
                                aria-label="Hapus filter bulan"
                                onClick={() => applyFilters({ month: '' })}
                                className="ml-1 rounded hover:bg-primary/20"
                            >
                                <X className="h-3.5 w-3.5" />
                            </button>
                        </span>
                    )}
                    {activeLocation && (
                        <span className="inline-flex items-center gap-1.5 rounded-[6px] border border-primary/30 bg-primary/10 px-2.5 py-1 font-medium text-primary">
                            <MapPin className="h-3.5 w-3.5" />
                            Rak: {activeLocation.code} — {activeLocation.name}
                            <button
                                type="button"
                                aria-label="Hapus filter rak"
                                onClick={() =>
                                    applyFilters({ location_id: '' })
                                }
                                className="ml-1 rounded hover:bg-primary/20"
                            >
                                <X className="h-3.5 w-3.5" />
                            </button>
                        </span>
                    )}
                </div>
            )}

            {/* Calendar View vs Main Batch Table */}
            {viewMode === 'calendar' ? (
                <ExpiryCalendarView
                    calendarDays={calendarDays}
                    onSelectMonth={(monthKey) => {
                        setViewMode('list');
                        applyFilters({ month: monthKey });
                    }}
                />
            ) : (
            <div className="overflow-hidden rounded-[10px] border border-border bg-card">
                {batches.length === 0 ? (
                    <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                        <PackageX className="h-10 w-10 text-muted-foreground/60" />
                        <p className="mt-3 text-sm font-semibold text-foreground">
                            Tidak ada batch yang cocok dengan filter aktif
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Ubah kata kunci pencarian atau reset filter untuk
                            melihat seluruh stok aktif.
                        </p>
                        {hasActiveFilter && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="mt-4"
                                onClick={resetAllFilters}
                            >
                                Reset Filter
                            </Button>
                        )}
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow className="bg-muted/40 hover:bg-muted/40">
                                    <TableHead className="min-w-[220px]">
                                        Obat & SKU
                                    </TableHead>
                                    <TableHead className="min-w-[150px]">
                                        Batch & Rak
                                    </TableHead>
                                    <TableHead className="min-w-[155px]">
                                        Sisa Stok
                                    </TableHead>
                                    <TableHead className="min-w-[185px]">
                                        Kadaluarsa (4-Tier)
                                    </TableHead>
                                    <TableHead className="min-w-[165px]">
                                        Batas Retur PBF
                                    </TableHead>
                                    <TableHead className="min-w-[185px]">
                                        Deadstock Radar
                                    </TableHead>
                                    <TableHead className="min-w-[130px] text-right">
                                        Nilai Aset
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {batches.map((batch) => {
                                    const tierStyle =
                                        TIER_MAP[batch.expiry_tier];

                                    return (
                                        <TableRow
                                            key={batch.id}
                                            className={tierStyle.rowTint}
                                        >
                                            <TableCell>
                                                <div className="font-semibold text-foreground">
                                                    {batch.medicine_name}
                                                </div>
                                                <div className="mt-0.5 flex items-center gap-2 text-xs text-muted-foreground">
                                                    <span className="font-mono">
                                                        {batch.sku}
                                                    </span>
                                                    <span>·</span>
                                                    <span>
                                                        {batch.category}
                                                    </span>
                                                </div>
                                            </TableCell>

                                            <TableCell>
                                                <div className="flex items-center gap-1.5">
                                                    <span className="font-mono text-xs font-semibold text-foreground">
                                                        {batch.batch_number}
                                                    </span>
                                                    {batch.status ===
                                                        'quarantined' && (
                                                        <span className="rounded-[4px] border border-tier-expired-border bg-tier-expired-bg px-1.5 py-0.5 text-[10px] font-semibold text-tier-expired-ink">
                                                            Karantina
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground">
                                                    <span className="rounded-[4px] bg-muted px-1.5 py-0.5 font-mono text-[11px] font-medium text-foreground">
                                                        {batch.location_code}
                                                    </span>
                                                    <span className="truncate">
                                                        {batch.zone_label}
                                                    </span>
                                                </div>
                                            </TableCell>

                                            {/* Decoupled Stock Progress Bar */}
                                            <TableCell>
                                                <div className="flex items-baseline justify-between text-xs tabular-nums">
                                                    <span className="font-semibold text-foreground">
                                                        {batch.current_qty}{' '}
                                                        <span className="font-normal text-muted-foreground">
                                                            / {batch.initial_qty}{' '}
                                                            {batch.base_unit}
                                                        </span>
                                                    </span>
                                                    <span className="text-[11px] text-muted-foreground">
                                                        {batch.stock_pct}%
                                                    </span>
                                                </div>
                                                <div className="mt-1.5 h-1.5 w-full overflow-hidden rounded-[4px] bg-muted">
                                                    <div
                                                        style={{
                                                            width: `${batch.stock_pct}%`,
                                                        }}
                                                        className="h-full rounded-[4px] bg-primary/75"
                                                    />
                                                </div>
                                            </TableCell>

                                            {/* 4-Tier Expiry Pill + Countdown */}
                                            <TableCell>
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-[6px] border px-2 py-0.5 text-xs font-semibold ${tierStyle.pillClass}`}
                                                >
                                                    <span
                                                        className={`h-1.5 w-1.5 rounded-full ${tierStyle.dotClass}`}
                                                    />
                                                    {tierStyle.shortLabel}
                                                    {batch.is_expired_locked && (
                                                        <Lock className="h-3 w-3" />
                                                    )}
                                                </span>
                                                <div className="mt-1 text-xs font-medium text-foreground tabular-nums">
                                                    {batch.expired_at_formatted}
                                                </div>
                                                <div className="text-[11px] text-muted-foreground tabular-nums">
                                                    {formatExpiryCountdown(
                                                        batch.days_until_expiry,
                                                    )}
                                                </div>
                                            </TableCell>

                                            {/* Return Window PBF */}
                                            <TableCell>
                                                <div className="text-xs font-medium text-foreground">
                                                    {batch.supplier_code}
                                                </div>
                                                {batch.is_expired_locked ? (
                                                    <span className="mt-1 inline-block text-[11px] font-medium text-tier-expired-ink">
                                                        Siap karantina /
                                                        pemusnahan
                                                    </span>
                                                ) : batch.is_return_urgent ? (
                                                    <div className="mt-1">
                                                        <span className="inline-flex items-center gap-1 rounded-[6px] border border-tier-warning-border bg-tier-warning-bg px-1.5 py-0.5 text-[11px] font-semibold text-tier-warning-ink tabular-nums">
                                                            <Clock className="h-3 w-3" />
                                                            H-
                                                            {
                                                                batch.days_to_return_deadline
                                                            }{' '}
                                                            batas retur
                                                        </span>
                                                        <div className="mt-0.5 text-[11px] text-muted-foreground tabular-nums">
                                                            s.d.{' '}
                                                            {
                                                                batch.return_deadline_formatted
                                                            }
                                                        </div>
                                                    </div>
                                                ) : batch.is_return_missed ? (
                                                    <span className="mt-1 inline-block text-[11px] font-medium text-muted-foreground">
                                                        Jendela retur terlewat
                                                    </span>
                                                ) : batch.return_deadline_formatted ? (
                                                    <div className="mt-1 text-[11px] text-muted-foreground tabular-nums">
                                                        Batas:{' '}
                                                        {
                                                            batch.return_deadline_formatted
                                                        }
                                                    </div>
                                                ) : (
                                                    <span className="text-xs text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                                {batch.is_return_eligible && (
                                                    <Link
                                                        href={returnsIndex.url({
                                                            query: {
                                                                batch_id:
                                                                    batch.id,
                                                            },
                                                        })}
                                                        className="mt-1.5 inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:underline"
                                                    >
                                                        <Undo2 className="h-3 w-3" />
                                                        Ajukan Retur
                                                    </Link>
                                                )}
                                            </TableCell>

                                            {/* Deadstock Radar */}
                                            <TableCell>
                                                {batch.deadstock
                                                    .is_deadstock_risk ? (
                                                    <div>
                                                        <span className="inline-flex items-center gap-1 rounded-[6px] border border-anomaly-border bg-anomaly-bg px-2 py-0.5 text-[11px] font-semibold text-anomaly-ink tabular-nums">
                                                            <AlertTriangle className="h-3 w-3" />
                                                            {batch.deadstock
                                                                .is_zero_movement_30d
                                                                ? 'Zero Move ≥30 Hr'
                                                                : `Sisa ~${batch.deadstock.projected_waste_qty} ${batch.base_unit}`}
                                                        </span>
                                                        <div className="mt-1 text-[11px] text-muted-foreground tabular-nums">
                                                            Burn:{' '}
                                                            {batch.deadstock.avg_daily_burn.toFixed(
                                                                2,
                                                            )}
                                                            /hr · Potensi rugi{' '}
                                                            {formatRupiah(
                                                                batch.deadstock
                                                                    .projected_waste_value,
                                                            )}
                                                        </div>
                                                    </div>
                                                ) : (
                                                    <div className="text-xs text-muted-foreground tabular-nums">
                                                        Burn:{' '}
                                                        {batch.deadstock.avg_daily_burn.toFixed(
                                                            2,
                                                        )}
                                                        /hr
                                                        <div className="text-[11px]">
                                                            {batch.is_expired_locked
                                                                ? 'Sudah expired'
                                                                : 'Terserap sebelum ED'}
                                                        </div>
                                                    </div>
                                                )}
                                            </TableCell>

                                            {/* Valuation */}
                                            <TableCell className="text-right tabular-nums">
                                                <div className="font-semibold text-foreground">
                                                    {formatRupiah(
                                                        batch.stock_value,
                                                    )}
                                                </div>
                                                <div className="mt-0.5 text-[11px] text-muted-foreground">
                                                    @{formatRupiah(batch.unit_price)}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>
                    </div>
                )}
            </div>
            )}
        </div>
    );
}

ExpiryRadarIndex.layout = {
    breadcrumbs: [{ title: 'Expiry Radar', href: expiryRadarIndex().url }],
};
