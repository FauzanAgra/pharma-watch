import { Head, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    ArrowUpFromLine,
    CheckCircle2,
    Layers,
    Loader2,
    Lock,
    ShieldCheck,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    index as dispensingIndex,
    preview as dispensingPreview,
    store as dispensingStore,
} from '@/routes/dispensing';

interface MedicineOption {
    id: number;
    sku: string;
    name: string;
    category: string;
    base_unit: string;
    active_stock: number;
    locked_stock: number;
    active_batches_count: number;
}

interface RecentDispensingRow {
    id: number;
    occurred_at: string;
    reference_number: string;
    sku: string;
    medicine_name: string;
    base_unit: string;
    batch_number: string;
    location_code: string;
    expired_at: string;
    qty_out: number;
    balance_before: number;
    balance_after: number;
    performed_by: string;
    notes: string;
}

interface AllocationItem {
    batch_id: number;
    batch_number: string;
    location_code: string;
    location_name: string;
    expired_at: string;
    expired_at_formatted: string;
    days_until_expiry: number;
    expiry_tier: 'expired' | 'critical' | 'warning' | 'safe';
    expiry_tier_label: string;
    available_qty: number;
    allocated_qty: number;
    remaining_after: number;
    will_deplete: boolean;
    unit_price: number;
    subtotal: number;
}

interface SkippedBatchItem {
    batch_id: number;
    batch_number: string;
    location_code: string;
    expired_at_formatted: string;
    days_until_expiry: number;
    current_qty: number;
    status: string;
    reason: string;
}

interface FefoPreviewResponse {
    medicine_id: number;
    medicine_name: string;
    base_unit: string;
    requested_qty: number;
    available_active_qty: number;
    locked_expired_qty: number;
    can_fulfill: boolean;
    shortfall_qty: number;
    total_estimated_value: number;
    allocations: AllocationItem[];
    skipped_batches: SkippedBatchItem[];
}

interface Props {
    medicines: MedicineOption[];
    recentDispensings: RecentDispensingRow[];
}

function getCsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

const TIER_PILL: Record<AllocationItem['expiry_tier'], string> = {
    expired:
        'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink',
    critical:
        'border-tier-critical-border bg-tier-critical-bg text-tier-critical-ink',
    warning:
        'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink',
    safe: 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink',
};

export default function DispensingIndex({
    medicines,
    recentDispensings,
}: Props) {
    const firstWithStock =
        medicines.find((m) => m.active_stock > 0) ?? medicines[0];

    const form = useForm<{
        medicine_id: number | '';
        qty: number | '';
        reference_number: string;
        notes: string;
    }>({
        medicine_id: firstWithStock?.id ?? '',
        qty: 10,
        reference_number: '',
        notes: '',
    });

    const [preview, setPreview] = useState<FefoPreviewResponse | null>(null);
    const [loadingPreview, setLoadingPreview] = useState(false);

    const selectedMed = medicines.find((m) => m.id === form.data.medicine_id);

    useEffect(() => {
        const medId = Number(form.data.medicine_id);
        const qty = Number(form.data.qty);

        if (!medId || !qty || qty < 1) {
            setPreview(null);
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            setLoadingPreview(true);
            try {
                const res = await fetch(dispensingPreview.url(), {
                    method: 'POST',
                    signal: controller.signal,
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-XSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ medicine_id: medId, qty }),
                });

                if (res.ok) {
                    const data: FefoPreviewResponse = await res.json();
                    setPreview(data);
                }
            } catch {
                // Ignore abort / transient errors
            } finally {
                setLoadingPreview(false);
            }
        }, 160);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [form.data.medicine_id, form.data.qty]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(dispensingStore.url(), {
            preserveScroll: true,
            onSuccess: () => {
                form.setData((prev) => ({
                    ...prev,
                    reference_number: '',
                    notes: '',
                }));
            },
        });
    };

    return (
        <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-6 p-4 md:p-6">
            <Head title="Pengeluaran Obat FEFO" />

            <div>
                <h1 className="text-2xl font-bold tracking-tight text-foreground">
                    Pengeluaran Obat Otomatis (Smart FEFO)
                </h1>
                <p className="mt-1 text-sm text-muted-foreground">
                    Sistem memotong batch dengan tanggal kadaluarsa terdekat
                    lebih dahulu (First Expired First Out) dan mengunci batch
                    expired secara otomatis.
                </p>
            </div>

            {/* Split Workspace: Form (Left) + Live FEFO Preview (Right) */}
            <div className="grid gap-5 lg:grid-cols-12">
                {/* Left: Dispensing Form */}
                <form
                    onSubmit={handleSubmit}
                    className="flex flex-col gap-4 rounded-[10px] border border-border bg-card p-5 lg:col-span-5"
                >
                    <div className="flex items-center justify-between border-b border-border pb-3">
                        <div className="flex items-center gap-2">
                            <ArrowUpFromLine className="h-4 w-4 text-primary" />
                            <h2 className="text-base font-semibold text-foreground">
                                Form Pengeluaran Stok
                            </h2>
                        </div>
                        <span className="inline-flex items-center gap-1 rounded-[6px] border border-tier-safe-border bg-tier-safe-bg px-2 py-0.5 text-[11px] font-semibold text-tier-safe-ink">
                            <ShieldCheck className="h-3 w-3" />
                            FEFO Terkunci
                        </span>
                    </div>

                    <div className="min-w-0 space-y-1.5">
                        <Label htmlFor="medicine_id">Pilih Obat (SKU)</Label>
                        <select
                            id="medicine_id"
                            value={form.data.medicine_id}
                            onChange={(e) =>
                                form.setData(
                                    'medicine_id',
                                    e.target.value
                                        ? Number(e.target.value)
                                        : '',
                                )
                            }
                            className="h-10 w-full min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 text-sm text-foreground focus:ring-2 focus:ring-ring focus:outline-none"
                        >
                            <option value="">-- Pilih obat --</option>
                            {medicines.map((med) => (
                                <option key={med.id} value={med.id}>
                                    [{med.sku}] {med.name} — Aktif:{' '}
                                    {med.active_stock} {med.base_unit}
                                    {med.locked_stock > 0
                                        ? ` (${med.locked_stock} terkunci)`
                                        : ''}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.medicine_id} />

                        {selectedMed && (
                            <div className="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                <span className="rounded-[6px] border border-border bg-muted/50 px-2 py-1 font-medium text-foreground tabular-nums">
                                    Stok Layak Pakai:{' '}
                                    <strong>
                                        {selectedMed.active_stock}{' '}
                                        {selectedMed.base_unit}
                                    </strong>{' '}
                                    ({selectedMed.active_batches_count} batch)
                                </span>
                                {selectedMed.locked_stock > 0 && (
                                    <span className="inline-flex items-center gap-1 rounded-[6px] border border-tier-expired-border bg-tier-expired-bg px-2 py-1 font-medium text-tier-expired-ink tabular-nums">
                                        <Lock className="h-3 w-3" />
                                        {selectedMed.locked_stock}{' '}
                                        {selectedMed.base_unit} expired/karantina
                                        terkunci
                                    </span>
                                )}
                            </div>
                        )}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="qty">
                                Jumlah Keluar (
                                {selectedMed?.base_unit ?? 'Unit'})
                            </Label>
                            <Input
                                id="qty"
                                type="number"
                                min={1}
                                value={form.data.qty}
                                onChange={(e) =>
                                    form.setData(
                                        'qty',
                                        e.target.value
                                            ? Number(e.target.value)
                                            : '',
                                    )
                                }
                                className="tabular-nums"
                                required
                            />
                            <InputError message={form.errors.qty} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="reference_number">
                                No. Resep / Referensi (Opsional)
                            </Label>
                            <Input
                                id="reference_number"
                                value={form.data.reference_number}
                                onChange={(e) =>
                                    form.setData(
                                        'reference_number',
                                        e.target.value,
                                    )
                                }
                                placeholder="Otomatis: DSP-YYYYMM-XXXX"
                                className="font-mono text-xs"
                            />
                            <InputError
                                message={form.errors.reference_number}
                            />
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="notes">Catatan Pelayanan</Label>
                        <Input
                            id="notes"
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                            placeholder="Contoh: Resep rawat jalan poli penyakit dalam"
                        />
                        <InputError message={form.errors.notes} />
                    </div>

                    <div className="mt-auto pt-2">
                        <Button
                            type="submit"
                            className="w-full"
                            disabled={
                                form.processing ||
                                !form.data.medicine_id ||
                                !form.data.qty ||
                                (preview !== null && !preview.can_fulfill)
                            }
                        >
                            {form.processing ? (
                                <>
                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                    Memproses Alokasi FEFO...
                                </>
                            ) : (
                                <>
                                    <CheckCircle2 className="mr-2 h-4 w-4" />
                                    Konfirmasi Pengeluaran FEFO
                                </>
                            )}
                        </Button>
                    </div>
                </form>

                {/* Right: Live FEFO Allocation Preview Card */}
                <div className="flex flex-col gap-4 rounded-[10px] border border-border bg-card p-5 lg:col-span-7">
                    <div className="flex items-center justify-between border-b border-border pb-3">
                        <div className="flex items-center gap-2">
                            <Layers className="h-4 w-4 text-primary" />
                            <h2 className="text-base font-semibold text-foreground">
                                Pratinjau Alokasi Batch FEFO (Real-Time)
                            </h2>
                        </div>
                        {loadingPreview && (
                            <span className="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                Menghitung urutan...
                            </span>
                        )}
                    </div>

                    {!preview ? (
                        <div className="flex flex-1 items-center justify-center py-10 text-sm text-muted-foreground">
                            Pilih obat dan masukkan jumlah unit untuk melihat
                            simulasi pemotongan batch FEFO.
                        </div>
                    ) : (
                        <>
                            {/* Status Banner */}
                            {preview.can_fulfill ? (
                                <div className="flex flex-wrap items-center justify-between gap-2 rounded-[8px] border border-tier-safe-border bg-tier-safe-bg px-3.5 py-2.5 text-xs text-tier-safe-ink">
                                    <span className="flex items-center gap-2 font-semibold">
                                        <CheckCircle2 className="h-4 w-4 shrink-0" />
                                        Stok aktif mencukupi: akan memotong{' '}
                                        {preview.allocations.length} batch
                                        secara berurutan (ED terdekat).
                                    </span>
                                    <span className="font-mono font-semibold tabular-nums">
                                        Nilai:{' '}
                                        {formatRupiah(
                                            preview.total_estimated_value,
                                        )}
                                    </span>
                                </div>
                            ) : (
                                <div className="flex items-start gap-2.5 rounded-[8px] border border-tier-expired-border bg-tier-expired-bg px-3.5 py-2.5 text-xs text-tier-expired-ink">
                                    <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                                    <div>
                                        <p className="font-semibold">
                                            Stok aktif tidak mencukupi (kurang{' '}
                                            {preview.shortfall_qty}{' '}
                                            {preview.base_unit})
                                        </p>
                                        <p className="mt-0.5 opacity-90">
                                            Tersedia{' '}
                                            {preview.available_active_qty}{' '}
                                            {preview.base_unit} layak pakai.
                                            Transaksi ditolak otomatis agar
                                            batch expired tidak ikut keluar.
                                        </p>
                                    </div>
                                </div>
                            )}

                            {/* Planned FEFO Allocations */}
                            {preview.allocations.length > 0 && (
                                <div className="space-y-2">
                                    <p className="text-xs font-semibold text-muted-foreground">
                                        Urutan Pemotongan Batch (ED Terdekat
                                        Dahulu)
                                    </p>
                                    <div className="space-y-2">
                                        {preview.allocations.map((alloc, i) => (
                                            <div
                                                key={alloc.batch_id}
                                                className="flex flex-wrap items-center justify-between gap-3 rounded-[8px] border border-border bg-background px-3.5 py-2.5 text-xs"
                                            >
                                                <div className="flex items-center gap-3">
                                                    <span className="flex h-6 w-6 items-center justify-center rounded-full bg-primary/10 font-mono text-[11px] font-bold text-primary">
                                                        {i + 1}
                                                    </span>
                                                    <div>
                                                        <div className="flex items-center gap-2">
                                                            <span className="font-mono font-semibold text-foreground">
                                                                {
                                                                    alloc.batch_number
                                                                }
                                                            </span>
                                                            <span className="rounded-[4px] bg-muted px-1.5 py-0.5 font-mono text-[11px]">
                                                                Rak{' '}
                                                                {
                                                                    alloc.location_code
                                                                }
                                                            </span>
                                                            <span
                                                                className={`rounded-[6px] border px-1.5 py-0.5 text-[10px] font-semibold ${TIER_PILL[alloc.expiry_tier]}`}
                                                            >
                                                                ED{' '}
                                                                {
                                                                    alloc.expired_at_formatted
                                                                }
                                                            </span>
                                                        </div>
                                                        <p className="mt-0.5 text-[11px] text-muted-foreground tabular-nums">
                                                            Sisa waktu:{' '}
                                                            {
                                                                alloc.days_until_expiry
                                                            }{' '}
                                                            hari · Subtotal{' '}
                                                            {formatRupiah(
                                                                alloc.subtotal,
                                                            )}
                                                        </p>
                                                    </div>
                                                </div>

                                                <div className="flex items-center gap-2 tabular-nums">
                                                    <span className="rounded-[6px] bg-primary/10 px-2 py-1 font-mono font-bold text-primary">
                                                        -{alloc.allocated_qty}{' '}
                                                        {preview.base_unit}
                                                    </span>
                                                    <span className="flex items-center gap-1 text-muted-foreground">
                                                        <span>
                                                            {
                                                                alloc.available_qty
                                                            }
                                                        </span>
                                                        <ArrowRight className="h-3 w-3" />
                                                        <strong className="text-foreground">
                                                            {
                                                                alloc.remaining_after
                                                            }
                                                        </strong>
                                                    </span>
                                                    {alloc.will_deplete && (
                                                        <span className="rounded-[4px] border border-border bg-muted px-1.5 py-0.5 text-[10px] font-semibold text-muted-foreground">
                                                            Habis
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* Locked / Skipped Expired Batches */}
                            {preview.skipped_batches.length > 0 && (
                                <div className="space-y-2 rounded-[8px] border border-tier-expired-border bg-tier-expired-bg/50 p-3">
                                    <div className="flex items-center gap-1.5 text-xs font-semibold text-tier-expired-ink">
                                        <Lock className="h-3.5 w-3.5" />
                                        Batch Terkunci yang Dilewati Otomatis (
                                        {preview.skipped_batches.length})
                                    </div>
                                    <div className="space-y-1.5">
                                        {preview.skipped_batches.map((skip) => (
                                            <div
                                                key={skip.batch_id}
                                                className="flex flex-wrap items-center justify-between gap-2 text-xs text-tier-expired-ink/90"
                                            >
                                                <div className="flex items-center gap-2">
                                                    <span className="font-mono font-semibold">
                                                        {skip.batch_number}
                                                    </span>
                                                    <span className="font-mono text-[11px]">
                                                        ({skip.location_code})
                                                    </span>
                                                    <span>
                                                        ED{' '}
                                                        {
                                                            skip.expired_at_formatted
                                                        }
                                                    </span>
                                                </div>
                                                <span className="font-medium tabular-nums">
                                                    {skip.current_qty}{' '}
                                                    {preview.base_unit} ·{' '}
                                                    {skip.reason}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </>
                    )}
                </div>
            </div>

            {/* Recent FEFO Dispensing Table */}
            <div className="overflow-hidden rounded-[10px] border border-border bg-card">
                <div className="flex items-center justify-between border-b border-border px-4 py-3">
                    <h2 className="text-sm font-semibold text-foreground">
                        Riwayat Pengeluaran FEFO Terbaru (25 Mutasi Terakhir)
                    </h2>
                    <span className="text-xs text-muted-foreground">
                        Append-only stock ledger (`out_fefo`)
                    </span>
                </div>
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>Waktu</TableHead>
                                <TableHead>No. Referensi</TableHead>
                                <TableHead>Obat & SKU</TableHead>
                                <TableHead>Batch & Rak</TableHead>
                                <TableHead className="text-right">
                                    Keluar
                                </TableHead>
                                <TableHead className="text-right">
                                    Saldo Batch
                                </TableHead>
                                <TableHead>Petugas</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {recentDispensings.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="py-10 text-center text-sm text-muted-foreground"
                                    >
                                        Belum ada riwayat pengeluaran FEFO.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                recentDispensings.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="text-xs text-muted-foreground tabular-nums">
                                            {row.occurred_at}
                                        </TableCell>
                                        <TableCell className="font-mono text-xs font-semibold text-foreground">
                                            {row.reference_number}
                                        </TableCell>
                                        <TableCell>
                                            <div className="text-sm font-medium text-foreground">
                                                {row.medicine_name}
                                            </div>
                                            <div className="font-mono text-[11px] text-muted-foreground">
                                                {row.sku}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex items-center gap-1.5">
                                                <span className="font-mono text-xs font-semibold">
                                                    {row.batch_number}
                                                </span>
                                                <span className="rounded-[4px] bg-muted px-1.5 py-0.5 font-mono text-[11px]">
                                                    {row.location_code}
                                                </span>
                                            </div>
                                            <div className="text-[11px] text-muted-foreground tabular-nums">
                                                ED {row.expired_at}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right font-mono text-xs font-bold text-tier-critical-ink tabular-nums">
                                            -{row.qty_out} {row.base_unit}
                                        </TableCell>
                                        <TableCell className="text-right text-xs text-muted-foreground tabular-nums">
                                            {row.balance_before} &rarr;{' '}
                                            <strong className="text-foreground">
                                                {row.balance_after}
                                            </strong>
                                        </TableCell>
                                        <TableCell className="text-xs text-muted-foreground">
                                            {row.performed_by}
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

DispensingIndex.layout = {
    breadcrumbs: [{ title: 'Pengeluaran FEFO', href: dispensingIndex().url }],
};
