import { Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowUpRight,
    Clock,
    Grid2x2,
    Loader2,
    Lock,
    PackageOpen,
    Thermometer,
} from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { index as dispensingIndex } from '@/routes/dispensing';
import { index as expiryRadarIndex } from '@/routes/expiry-radar';
import { inspector as shelfInspector } from '@/routes/shelves';

export type ShelfTierKey = 'expired' | 'critical' | 'warning' | 'safe' | 'empty';

export interface ShelfBinData {
    id: number;
    code: string;
    name: string;
    rack_group: string;
    grid_row: number;
    grid_col: number;
    temperature_range: string | null;
    max_capacity_units: number;
    total_qty: number;
    occupancy_pct: number;
    batch_count: number;
    at_risk_count: number;
    total_value: number;
    worst_tier: ShelfTierKey;
}

export interface ShelfZoneGroup {
    zone: string;
    label: string;
    short_label: string;
    bins: ShelfBinData[];
    max_row: number;
    max_col: number;
    total_bins: number;
    at_risk_bins: number;
    total_batches: number;
}

interface InspectorBatch {
    id: number;
    sku: string;
    medicine_name: string;
    base_unit: string;
    batch_number: string;
    supplier_code: string;
    status: string;
    status_label: string;
    current_qty: number;
    initial_qty: number;
    expired_at_formatted: string;
    days_until_expiry: number;
    expiry_tier: 'expired' | 'critical' | 'warning' | 'safe';
    expiry_tier_label: string;
    is_expired_locked: boolean;
    is_return_urgent: boolean;
    days_to_return_deadline: number | null;
    is_deadstock_risk: boolean;
    stock_value: number;
}

interface InspectorPayload {
    location: {
        id: number;
        code: string;
        name: string;
        zone: string;
        zone_label: string;
        rack_group: string;
        grid_row: number;
        grid_col: number;
        temperature_range: string | null;
        max_capacity_units: number;
        total_qty: number;
        occupancy_pct: number;
        total_value: number;
        worst_tier: ShelfTierKey;
    };
    batches: InspectorBatch[];
}

interface Props {
    zones: ShelfZoneGroup[];
    summary: {
        total_bins: number;
        occupied_bins: number;
        at_risk_bins: number;
    };
}

const BIN_STYLE: Record<
    ShelfTierKey,
    { card: string; dot: string; label: string; bar: string }
> = {
    expired: {
        card: 'border-tier-expired-border bg-tier-expired-bg/70 hover:border-tier-expired-ink',
        dot: 'bg-tier-expired-ink',
        label: 'Expired',
        bar: 'bg-tier-expired-ink',
    },
    critical: {
        card: 'border-tier-critical-border bg-tier-critical-bg/65 hover:border-tier-critical-ink',
        dot: 'bg-tier-critical-ink',
        label: 'Kritis',
        bar: 'bg-tier-critical-ink',
    },
    warning: {
        card: 'border-tier-warning-border bg-tier-warning-bg/60 hover:border-tier-warning-ink',
        dot: 'bg-tier-warning-ink',
        label: 'Waspada',
        bar: 'bg-tier-warning-ink',
    },
    safe: {
        card: 'border-tier-safe-border bg-tier-safe-bg/50 hover:border-tier-safe-ink',
        dot: 'bg-tier-safe-ink',
        label: 'Aman',
        bar: 'bg-tier-safe-ink',
    },
    empty: {
        card: 'border-border bg-muted/30 hover:border-muted-foreground/50',
        dot: 'bg-muted-foreground/40',
        label: 'Kosong',
        bar: 'bg-muted-foreground/30',
    },
};

const PILL_CLASS: Record<InspectorBatch['expiry_tier'], string> = {
    expired:
        'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink',
    critical:
        'border-tier-critical-border bg-tier-critical-bg text-tier-critical-ink',
    warning:
        'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink',
    safe: 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink',
};

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

export function ShelfHeatmapPanel({ zones, summary }: Props) {
    const defaultZone =
        zones.find((z) => z.total_bins > 0)?.zone ?? zones[0]?.zone ?? 'ambient';
    const [activeZoneKey, setActiveZoneKey] = useState<string>(defaultZone);
    const [sheetOpen, setSheetOpen] = useState(false);
    const [loadingBin, setLoadingBin] = useState(false);
    const [inspectorData, setInspectorData] = useState<InspectorPayload | null>(
        null,
    );

    const activeZone =
        zones.find((z) => z.zone === activeZoneKey) ?? zones[0] ?? null;

    const openBinInspector = async (bin: ShelfBinData) => {
        setSheetOpen(true);
        setLoadingBin(true);
        setInspectorData(null);

        try {
            const res = await fetch(shelfInspector.url(bin.id), {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const payload: InspectorPayload = await res.json();
                setInspectorData(payload);
            }
        } finally {
            setLoadingBin(false);
        }
    };

    const gridCols = Math.max(1, Math.min(6, activeZone?.max_col ?? 4));

    return (
        <div className="rounded-[10px] border border-border bg-card p-5">
            {/* Header + Legend */}
            <div className="flex flex-col gap-3 border-b border-border pb-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div className="flex items-center gap-2">
                        <Grid2x2 className="h-4 w-4 text-primary" />
                        <h2 className="text-base font-semibold text-foreground">
                            Peta Rak Interaktif 2D (Shelf Expiry Heatmap)
                        </h2>
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground tabular-nums">
                        {summary.occupied_bins}/{summary.total_bins} rak terisi ·{' '}
                        <span className="font-semibold text-tier-critical-ink">
                            {summary.at_risk_bins} rak memiliki batch berisiko
                        </span>{' '}
                        · Klik sel rak untuk inspeksi isi batch FEFO.
                    </p>
                </div>

                {/* Worst-Tier Legend */}
                <div className="flex flex-wrap items-center gap-3 text-[11px] text-muted-foreground">
                    {(['expired', 'critical', 'warning', 'safe', 'empty'] as const).map(
                        (tier) => (
                            <span
                                key={tier}
                                className="inline-flex items-center gap-1.5"
                            >
                                <span
                                    className={`h-2.5 w-2.5 rounded-full ${BIN_STYLE[tier].dot}`}
                                />
                                {BIN_STYLE[tier].label}
                            </span>
                        ),
                    )}
                </div>
            </div>

            {/* Zone Tabs */}
            <div className="mt-4 flex flex-wrap gap-2">
                {zones.map((zone) => {
                    const isActive = zone.zone === activeZone?.zone;
                    return (
                        <button
                            key={zone.zone}
                            type="button"
                            onClick={() => setActiveZoneKey(zone.zone)}
                            className={`inline-flex items-center gap-2 rounded-[8px] border px-3 py-1.5 text-xs font-semibold transition-colors ${
                                isActive
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border bg-background text-foreground hover:bg-muted/60'
                            }`}
                        >
                            <span>{zone.label}</span>
                            <span
                                className={`rounded px-1.5 py-0.5 text-[10px] tabular-nums ${
                                    isActive
                                        ? 'bg-primary-foreground/20 text-primary-foreground'
                                        : 'bg-muted text-muted-foreground'
                                }`}
                            >
                                {zone.total_bins} rak
                            </span>
                            {zone.at_risk_bins > 0 && (
                                <span
                                    className={`rounded px-1.5 py-0.5 text-[10px] tabular-nums ${
                                        isActive
                                            ? 'bg-white/25 text-white'
                                            : 'bg-tier-critical-bg text-tier-critical-ink'
                                    }`}
                                >
                                    {zone.at_risk_bins} berisiko
                                </span>
                            )}
                        </button>
                    );
                })}
            </div>

            {/* 2D Grid */}
            {!activeZone || activeZone.bins.length === 0 ? (
                <div className="mt-5 flex flex-col items-center justify-center rounded-[8px] border border-dashed border-border py-10 text-center text-xs text-muted-foreground">
                    <PackageOpen className="h-8 w-8 opacity-50" />
                    <p className="mt-2">
                        Belum ada lokasi rak aktif di zona ini.
                    </p>
                </div>
            ) : (
                <div
                    className="mt-4 grid gap-3"
                    style={{
                        gridTemplateColumns: `repeat(${gridCols}, minmax(0, 1fr))`,
                    }}
                >
                    {activeZone.bins.map((bin) => {
                        const style = BIN_STYLE[bin.worst_tier];
                        return (
                            <button
                                key={bin.id}
                                type="button"
                                onClick={() => openBinInspector(bin)}
                                style={{
                                    gridRowStart: bin.grid_row,
                                    gridColumnStart: Math.min(
                                        gridCols,
                                        bin.grid_col,
                                    ),
                                }}
                                className={`group flex flex-col justify-between rounded-[8px] border p-3 text-left transition-all ${style.card}`}
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <span className="font-mono text-sm font-bold text-foreground">
                                            {bin.code}
                                        </span>
                                        <p className="mt-0.5 line-clamp-1 text-[11px] text-muted-foreground">
                                            {bin.name}
                                        </p>
                                    </div>
                                    <span
                                        className={`mt-1 h-2.5 w-2.5 shrink-0 rounded-full ${style.dot}`}
                                        title={`Status terparah: ${style.label}`}
                                    />
                                </div>

                                <div className="mt-3 space-y-1.5">
                                    <div className="flex items-center justify-between text-[11px] tabular-nums">
                                        <span className="font-medium text-foreground">
                                            {bin.batch_count} batch
                                        </span>
                                        <span className="text-muted-foreground">
                                            {bin.occupancy_pct}% terisi
                                        </span>
                                    </div>
                                    <div className="h-1.5 w-full overflow-hidden rounded-[4px] bg-background/80">
                                        <div
                                            style={{
                                                width: `${bin.occupancy_pct}%`,
                                            }}
                                            className={`h-full rounded-[4px] ${style.bar}`}
                                        />
                                    </div>
                                    {bin.temperature_range && (
                                        <div className="flex items-center gap-1 text-[10px] text-muted-foreground">
                                            <Thermometer className="h-3 w-3" />
                                            <span>{bin.temperature_range}</span>
                                        </div>
                                    )}
                                </div>
                            </button>
                        );
                    })}
                </div>
            )}

            {/* Slide-Over Bin Inspector Drawer */}
            <Sheet open={sheetOpen} onOpenChange={setSheetOpen}>
                <SheetContent className="flex w-full flex-col gap-0 overflow-y-auto sm:max-w-lg">
                    <SheetHeader className="border-b border-border pb-4">
                        <SheetTitle className="flex items-center gap-2 font-mono text-lg">
                            {inspectorData
                                ? `Rak ${inspectorData.location.code}`
                                : 'Inspeksi Lokasi Rak'}
                        </SheetTitle>
                        <SheetDescription>
                            {inspectorData
                                ? `${inspectorData.location.name} · ${inspectorData.location.zone_label}`
                                : 'Memuat isi batch terurut FEFO...'}
                        </SheetDescription>
                    </SheetHeader>

                    {loadingBin || !inspectorData ? (
                        <div className="flex flex-1 items-center justify-center py-16 text-sm text-muted-foreground">
                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                            Mengambil data rak...
                        </div>
                    ) : (
                        <div className="flex flex-1 flex-col gap-4 py-4">
                            {/* Rack Specs */}
                            <div className="grid grid-cols-2 gap-3 rounded-[8px] border border-border bg-muted/30 p-3 text-xs">
                                <div>
                                    <span className="text-muted-foreground">
                                        Okupansi Rak
                                    </span>
                                    <div className="mt-1 font-semibold text-foreground tabular-nums">
                                        {inspectorData.location.total_qty} /{' '}
                                        {
                                            inspectorData.location
                                                .max_capacity_units
                                        }{' '}
                                        unit (
                                        {inspectorData.location.occupancy_pct}%)
                                    </div>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">
                                        Total Valuasi
                                    </span>
                                    <div className="mt-1 font-semibold text-foreground tabular-nums">
                                        {formatRupiah(
                                            inspectorData.location.total_value,
                                        )}
                                    </div>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">
                                        Spesifikasi Suhu
                                    </span>
                                    <div className="mt-1 font-medium text-foreground">
                                        {inspectorData.location
                                            .temperature_range ?? 'Standar'}
                                    </div>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">
                                        Koordinat Grid
                                    </span>
                                    <div className="mt-1 font-mono font-medium text-foreground">
                                        Baris {inspectorData.location.grid_row},
                                        Kolom {inspectorData.location.grid_col}
                                    </div>
                                </div>
                            </div>

                            {/* FEFO Batch List */}
                            <div>
                                <div className="mb-2 flex items-center justify-between text-xs font-semibold text-muted-foreground">
                                    <span>
                                        Daftar Batch Terurut FEFO (
                                        {inspectorData.batches.length})
                                    </span>
                                    <span>ED Terdekat di Atas</span>
                                </div>

                                {inspectorData.batches.length === 0 ? (
                                    <div className="rounded-[8px] border border-dashed border-border py-10 text-center text-xs text-muted-foreground">
                                        Rak ini sedang kosong (tidak ada batch
                                        aktif).
                                    </div>
                                ) : (
                                    <div className="space-y-2.5">
                                        {inspectorData.batches.map((batch) => (
                                            <div
                                                key={batch.id}
                                                className="rounded-[8px] border border-border bg-card p-3 text-xs"
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <p className="font-semibold text-foreground">
                                                            {
                                                                batch.medicine_name
                                                            }
                                                        </p>
                                                        <p className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                                                            {batch.sku} · Batch{' '}
                                                            <strong className="text-foreground">
                                                                {
                                                                    batch.batch_number
                                                                }
                                                            </strong>
                                                        </p>
                                                    </div>
                                                    <span
                                                        className={`inline-flex shrink-0 items-center gap-1 rounded-[6px] border px-2 py-0.5 text-[11px] font-semibold ${PILL_CLASS[batch.expiry_tier]}`}
                                                    >
                                                        {batch.is_expired_locked && (
                                                            <Lock className="h-3 w-3" />
                                                        )}
                                                        ED{' '}
                                                        {
                                                            batch.expired_at_formatted
                                                        }
                                                    </span>
                                                </div>

                                                <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] tabular-nums">
                                                    <span className="font-medium text-foreground">
                                                        Stok:{' '}
                                                        {batch.current_qty} /{' '}
                                                        {batch.initial_qty}{' '}
                                                        {batch.base_unit}
                                                    </span>
                                                    <span className="font-semibold text-foreground">
                                                        {formatRupiah(
                                                            batch.stock_value,
                                                        )}
                                                    </span>
                                                </div>

                                                {(batch.is_return_urgent ||
                                                    batch.is_deadstock_risk) && (
                                                    <div className="mt-2 flex flex-wrap gap-1.5">
                                                        {batch.is_return_urgent && (
                                                            <span className="inline-flex items-center gap-1 rounded-[4px] border border-tier-warning-border bg-tier-warning-bg px-1.5 py-0.5 text-[10px] font-semibold text-tier-warning-ink tabular-nums">
                                                                <Clock className="h-3 w-3" />
                                                                Retur H-
                                                                {
                                                                    batch.days_to_return_deadline
                                                                }
                                                            </span>
                                                        )}
                                                        {batch.is_deadstock_risk && (
                                                            <span className="inline-flex items-center gap-1 rounded-[4px] border border-anomaly-border bg-anomaly-bg px-1.5 py-0.5 text-[10px] font-semibold text-anomaly-ink">
                                                                <AlertTriangle className="h-3 w-3" />
                                                                Deadstock Risk
                                                            </span>
                                                        )}
                                                    </div>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>

                            {/* Footer Quick Actions */}
                            <div className="mt-auto flex flex-wrap gap-2 border-t border-border pt-4">
                                <Button
                                    asChild
                                    variant="default"
                                    size="sm"
                                    className="flex-1"
                                >
                                    <Link
                                        href={expiryRadarIndex.url({
                                            query: {
                                                location_id:
                                                    inspectorData.location.id,
                                            },
                                        })}
                                    >
                                        Buka di Expiry Radar
                                        <ArrowUpRight className="ml-1.5 h-3.5 w-3.5" />
                                    </Link>
                                </Button>
                                <Button
                                    asChild
                                    variant="outline"
                                    size="sm"
                                    className="flex-1"
                                >
                                    <Link href={dispensingIndex.url()}>
                                        Pengeluaran FEFO
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    )}
                </SheetContent>
            </Sheet>
        </div>
    );
}
