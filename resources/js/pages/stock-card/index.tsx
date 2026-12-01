import { Head, router } from '@inertiajs/react';
import {
    ArrowDownLeft,
    ArrowUpRight,
    BookOpenCheck,
    Download,
    Lock,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useState } from 'react';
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
    exportMethod as stockCardExport,
    index as stockCardIndex,
} from '@/routes/stock-card';

interface MovementRow {
    id: number;
    occurred_at: string;
    movement_type: string;
    movement_type_label: string;
    is_inbound: boolean;
    quantity_delta: number;
    balance_before: number;
    balance_after: number;
    unit_price_snapshot: number;
    reference_number: string;
    sku: string;
    medicine_name: string;
    base_unit: string;
    batch_number: string;
    expired_at: string;
    performed_by: string;
    notes: string;
}

interface Props {
    movements: MovementRow[];
    summary: {
        total_rows: number;
        total_in: number;
        total_out: number;
    };
    medicines: Array<{
        id: number;
        sku: string;
        name: string;
        base_unit: string;
    }>;
    batches: Array<{
        id: number;
        batch_number: string;
        expired_at: string;
        current_qty: number;
        status_label: string;
    }>;
    movementTypes: Array<{ value: string; label: string }>;
    filters: {
        medicine_id: number | '';
        batch_id: number | '';
        movement_type: string;
        search: string;
    };
}

const MOVEMENT_BADGE: Record<string, string> = {
    in: 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink',
    out_fefo:
        'border-tier-critical-border bg-tier-critical-bg text-tier-critical-ink',
    return_out:
        'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink',
    quarantine_move:
        'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink',
    disposal_out:
        'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink',
    adjustment: 'border-anomaly-border bg-anomaly-bg text-anomaly-ink',
};

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

export default function StockCardIndex({
    movements,
    summary,
    medicines,
    batches,
    movementTypes,
    filters,
}: Props) {
    const [searchText, setSearchText] = useState(filters.search);

    const applyFilters = (patch: Partial<Props['filters']>) => {
        const next = {
            medicine_id: filters.medicine_id,
            batch_id: filters.batch_id,
            movement_type: filters.movement_type,
            search: searchText,
            ...patch,
        };

        const query: Record<string, string | number> = {};
        if (next.medicine_id !== '') query.medicine_id = next.medicine_id;
        if (next.batch_id !== '') query.batch_id = next.batch_id;
        if (next.movement_type !== '') query.movement_type = next.movement_type;
        if (next.search.trim() !== '') query.search = next.search.trim();

        router.get(stockCardIndex.url({ query }), {}, {
            preserveState: true,
            replace: true,
        });
    };

    const hasFilters =
        filters.medicine_id !== '' ||
        filters.batch_id !== '' ||
        filters.movement_type !== '' ||
        filters.search !== '';

    return (
        <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-5 p-4 md:p-6">
            <Head title="Kartu Stok Digital (Stock Ledger)" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">
                        Kartu Stok Digital (Stock Ledger)
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Buku besar mutasi stok append-only yang mencatat setiap
                        penerimaan, pengeluaran FEFO, retur, karantina, dan
                        pemusnahan per batch.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <span className="inline-flex items-center gap-1.5 rounded-[6px] border border-border bg-card px-2.5 py-1 text-xs font-medium text-muted-foreground">
                        <Lock className="h-3.5 w-3.5 text-primary" />
                        Append-Only
                    </span>
                    <Button asChild variant="outline" size="sm">
                        <a
                            href={stockCardExport.url({
                                query: {
                                    ...(filters.medicine_id !== ''
                                        ? { medicine_id: filters.medicine_id }
                                        : {}),
                                    ...(filters.batch_id !== ''
                                        ? { batch_id: filters.batch_id }
                                        : {}),
                                    ...(filters.movement_type !== ''
                                        ? {
                                              movement_type:
                                                  filters.movement_type,
                                          }
                                        : {}),
                                },
                            })}
                        >
                            <Download className="mr-1.5 h-3.5 w-3.5" />
                            Export CSV
                        </a>
                    </Button>
                </div>
            </div>

            {/* Summary Strip */}
            <div className="grid gap-3.5 sm:grid-cols-3">
                <div className="rounded-[10px] border border-border bg-card p-4">
                    <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                        <span>Total Entri Mutasi</span>
                        <BookOpenCheck className="h-4 w-4 text-primary" />
                    </div>
                    <div className="mt-2 text-2xl font-bold text-foreground tabular-nums">
                        {summary.total_rows.toLocaleString('id-ID')}
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Menampilkan maksimal 100 mutasi terbaru
                    </p>
                </div>

                <div className="rounded-[10px] border border-border bg-card p-4">
                    <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                        <span>Total Unit Masuk</span>
                        <ArrowDownLeft className="h-4 w-4 text-tier-safe-ink" />
                    </div>
                    <div className="mt-2 text-2xl font-bold text-tier-safe-ink tabular-nums">
                        +{summary.total_in.toLocaleString('id-ID')}
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Penerimaan faktur & penyesuaian positif
                    </p>
                </div>

                <div className="rounded-[10px] border border-border bg-card p-4">
                    <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                        <span>Total Unit Keluar</span>
                        <ArrowUpRight className="h-4 w-4 text-tier-critical-ink" />
                    </div>
                    <div className="mt-2 text-2xl font-bold text-tier-critical-ink tabular-nums">
                        -{summary.total_out.toLocaleString('id-ID')}
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Pengeluaran FEFO, retur PBF, & pemusnahan
                    </p>
                </div>
            </div>

            {/* Filter Bar */}
            <div className="flex flex-col gap-3 rounded-[10px] border border-border bg-card p-3.5 lg:flex-row lg:items-center">
                <select
                    aria-label="Filter obat"
                    value={filters.medicine_id}
                    onChange={(e) =>
                        applyFilters({
                            medicine_id: e.target.value
                                ? Number(e.target.value)
                                : '',
                            batch_id: '',
                        })
                    }
                    className="h-9 w-full min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 text-sm text-foreground lg:w-64"
                >
                    <option value="">Semua Obat (SKU)</option>
                    {medicines.map((m) => (
                        <option key={m.id} value={m.id}>
                            [{m.sku}] {m.name}
                        </option>
                    ))}
                </select>

                {filters.medicine_id !== '' && (
                    <select
                        aria-label="Filter batch"
                        value={filters.batch_id}
                        onChange={(e) =>
                            applyFilters({
                                batch_id: e.target.value
                                    ? Number(e.target.value)
                                    : '',
                            })
                        }
                        className="h-9 w-full min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 font-mono text-xs text-foreground lg:w-56"
                    >
                        <option value="">Semua Batch Obat Ini</option>
                        {batches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {b.batch_number} (ED {b.expired_at} · Sisa{' '}
                                {b.current_qty})
                            </option>
                        ))}
                    </select>
                )}

                <select
                    aria-label="Filter jenis mutasi"
                    value={filters.movement_type}
                    onChange={(e) =>
                        applyFilters({ movement_type: e.target.value })
                    }
                    className="h-9 w-full min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 text-sm text-foreground lg:w-48"
                >
                    <option value="">Semua Tipe Mutasi</option>
                    {movementTypes.map((t) => (
                        <option key={t.value} value={t.value}>
                            {t.label}
                        </option>
                    ))}
                </select>

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilters({ search: searchText });
                    }}
                    className="flex flex-1 items-center gap-2"
                >
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={searchText}
                            onChange={(e) => setSearchText(e.target.value)}
                            placeholder="Cari no. referensi, batch, catatan, petugas..."
                            className="pl-9"
                        />
                    </div>
                    <Button type="submit" variant="secondary" size="sm">
                        Cari
                    </Button>
                </form>

                {hasFilters && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => {
                            setSearchText('');
                            router.get(stockCardIndex.url());
                        }}
                    >
                        <RotateCcw className="mr-1.5 h-3.5 w-3.5" />
                        Reset
                    </Button>
                )}
            </div>

            {/* Ledger Table */}
            <div className="overflow-hidden rounded-[10px] border border-border bg-card">
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>Waktu</TableHead>
                                <TableHead>Tipe Mutasi</TableHead>
                                <TableHead>Referensi</TableHead>
                                <TableHead>Obat & Batch</TableHead>
                                <TableHead className="text-right">
                                    Perubahan
                                </TableHead>
                                <TableHead className="text-right">
                                    Saldo Batch
                                </TableHead>
                                <TableHead className="text-right">
                                    Harga Snapshot
                                </TableHead>
                                <TableHead>Petugas & Catatan</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {movements.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={8}
                                        className="py-12 text-center text-sm text-muted-foreground"
                                    >
                                        Tidak ada mutasi stok sesuai filter.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                movements.map((m) => (
                                    <TableRow key={m.id}>
                                        <TableCell className="text-xs whitespace-nowrap text-muted-foreground tabular-nums">
                                            {m.occurred_at}
                                        </TableCell>
                                        <TableCell>
                                            <span
                                                className={`inline-flex rounded-[6px] border px-2 py-0.5 text-[11px] font-semibold ${
                                                    MOVEMENT_BADGE[
                                                        m.movement_type
                                                    ] ??
                                                    'border-border bg-muted text-foreground'
                                                }`}
                                            >
                                                {m.movement_type_label}
                                            </span>
                                        </TableCell>
                                        <TableCell className="font-mono text-xs font-semibold text-foreground">
                                            {m.reference_number}
                                        </TableCell>
                                        <TableCell>
                                            <div className="text-xs font-semibold text-foreground">
                                                {m.medicine_name}
                                            </div>
                                            <div className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                                                {m.batch_number} · ED{' '}
                                                {m.expired_at}
                                            </div>
                                        </TableCell>
                                        <TableCell
                                            className={`text-right font-mono text-xs font-bold tabular-nums ${
                                                m.is_inbound
                                                    ? 'text-tier-safe-ink'
                                                    : m.quantity_delta < 0
                                                      ? 'text-tier-critical-ink'
                                                      : 'text-muted-foreground'
                                            }`}
                                        >
                                            {m.quantity_delta > 0
                                                ? `+${m.quantity_delta}`
                                                : m.quantity_delta}{' '}
                                            {m.base_unit}
                                        </TableCell>
                                        <TableCell className="text-right text-xs text-muted-foreground tabular-nums">
                                            {m.balance_before} &rarr;{' '}
                                            <strong className="text-foreground">
                                                {m.balance_after}
                                            </strong>
                                        </TableCell>
                                        <TableCell className="text-right text-xs text-muted-foreground tabular-nums">
                                            {formatRupiah(
                                                m.unit_price_snapshot,
                                            )}
                                        </TableCell>
                                        <TableCell className="min-w-[180px] max-w-[260px] whitespace-normal break-words">
                                            <div className="text-xs font-medium text-foreground">
                                                {m.performed_by}
                                            </div>
                                            <div className="mt-0.5 text-[11px] leading-snug text-muted-foreground">
                                                {m.notes}
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </div>
    );
}

StockCardIndex.layout = {
    breadcrumbs: [{ title: 'Kartu Stok Digital', href: stockCardIndex().url }],
};
