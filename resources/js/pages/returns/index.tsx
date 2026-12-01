import { Head, router, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    FileDown,
    Plus,
    Undo2,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
    approve as returnApprove,
    index as returnsIndex,
    reject as returnReject,
    store as returnStore,
} from '@/routes/returns';

interface ReturnRow {
    id: number;
    return_number: string;
    supplier_name: string;
    supplier_code: string;
    sku: string;
    medicine_name: string;
    base_unit: string;
    batch_number: string;
    expired_at: string;
    quantity: number;
    estimated_value: number;
    status: 'draft' | 'approved' | 'submitted' | 'completed' | 'rejected';
    status_label: string;
    reason: string;
    requested_by: string;
    approved_by: string | null;
    created_at: string;
    approved_at: string | null;
    pdf_url: string;
}

interface EligibleBatch {
    id: number;
    sku: string;
    medicine_name: string;
    base_unit: string;
    batch_number: string;
    supplier_name: string;
    supplier_code: string;
    current_qty: number;
    unit_price: number;
    expired_at: string;
    return_deadline: string;
    days_to_return_deadline: number;
    is_return_urgent: boolean;
}

interface Props {
    returns: ReturnRow[];
    eligibleBatches: EligibleBatch[];
    canApprove: boolean;
    preselectedBatchId: number | '';
}

const STATUS_BADGE: Record<ReturnRow['status'], string> = {
    draft: 'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink',
    approved: 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink',
    submitted: 'border-primary/30 bg-primary/10 text-primary',
    completed: 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink',
    rejected:
        'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink',
};

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

export default function ReturnsIndex({
    returns,
    eligibleBatches,
    canApprove,
    preselectedBatchId,
}: Props) {
    const initialBatch =
        eligibleBatches.find((b) => b.id === preselectedBatchId) ??
        eligibleBatches[0];

    const [openModal, setOpenModal] = useState(Boolean(preselectedBatchId));

    const form = useForm<{
        medicine_batch_id: number | '';
        quantity: number | '';
        reason: string;
    }>({
        medicine_batch_id: initialBatch?.id ?? '',
        quantity: initialBatch?.current_qty ?? 1,
        reason: 'Mendekati kadaluarsa dalam jendela retur PBF (return window)',
    });

    const selectedBatch = eligibleBatches.find(
        (b) => b.id === form.data.medicine_batch_id,
    );

    const handleBatchChange = (id: number | '') => {
        const found = eligibleBatches.find((b) => b.id === id);
        form.setData({
            ...form.data,
            medicine_batch_id: id,
            quantity: found ? found.current_qty : 1,
        });
    };

    const submitDraft = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(returnStore.url(), {
            onSuccess: () => {
                setOpenModal(false);
            },
        });
    };

    const savedTotal = returns
        .filter((r) => ['approved', 'submitted', 'completed'].includes(r.status))
        .reduce((acc, r) => acc + r.estimated_value, 0);

    const draftCount = returns.filter((r) => r.status === 'draft').length;

    return (
        <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-5 p-4 md:p-6">
            <Head title="Retur Supplier (PBF) & Nota Retur PDF" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">
                        Retur Supplier (PBF) & Nota Retur
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Pengajuan retur batch dalam jendela return window PBF,
                        approval Apoteker (mutasi{' '}
                        <code className="font-mono text-xs">return_out</code>),
                        dan cetak Nota Retur PDF.
                    </p>
                </div>
                <Button
                    type="button"
                    size="sm"
                    disabled={eligibleBatches.length === 0}
                    onClick={() => setOpenModal(true)}
                >
                    <Plus className="mr-1.5 h-4 w-4" />
                    Ajukan Draft Retur PBF
                </Button>
            </div>

            {/* Summary Strip */}
            <div className="grid gap-3.5 sm:grid-cols-3">
                <div className="rounded-[10px] border border-border border-l-4 border-l-primary bg-card p-4">
                    <div className="text-xs font-semibold text-muted-foreground">
                        Total Nilai Aset Diselamatkan
                    </div>
                    <div className="mt-2 text-2xl font-bold text-primary tabular-nums">
                        {formatRupiah(savedTotal)}
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Akumulasi nota retur yang telah disetujui
                    </p>
                </div>
                <div className="rounded-[10px] border border-border bg-card p-4">
                    <div className="text-xs font-semibold text-muted-foreground">
                        Menunggu Approval Apoteker
                    </div>
                    <div className="mt-2 text-2xl font-bold text-tier-warning-ink tabular-nums">
                        {draftCount} dokumen
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        {canApprove
                            ? 'Anda dapat menyetujui atau menolak draft retur'
                            : 'Hanya Apoteker yang dapat menyetujui & cetak PDF'}
                    </p>
                </div>
                <div className="rounded-[10px] border border-border bg-card p-4">
                    <div className="text-xs font-semibold text-muted-foreground">
                        Batch Eligible Return Window
                    </div>
                    <div className="mt-2 text-2xl font-bold text-foreground tabular-nums">
                        {eligibleBatches.length} batch
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Batch aktif yang belum melewati batas hari retur PBF
                    </p>
                </div>
            </div>

            {/* Returns Table */}
            <div className="overflow-hidden rounded-[10px] border border-border bg-card">
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>No. Retur</TableHead>
                                <TableHead>Supplier (PBF)</TableHead>
                                <TableHead>Obat & Batch</TableHead>
                                <TableHead className="text-right">
                                    Qty & Nilai
                                </TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Pengaju / Approver</TableHead>
                                <TableHead className="text-right">
                                    Aksi
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {returns.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="py-12 text-center text-sm text-muted-foreground"
                                    >
                                        <Undo2 className="mx-auto mb-2 h-8 w-8 opacity-40" />
                                        Belum ada pengajuan retur supplier. Klik
                                        "Ajukan Draft Retur PBF" untuk memulai.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                returns.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell>
                                            <div className="font-mono text-xs font-bold text-foreground">
                                                {row.return_number}
                                            </div>
                                            <div className="text-[11px] text-muted-foreground tabular-nums">
                                                {row.created_at}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <div className="text-xs font-semibold text-foreground">
                                                {row.supplier_name}
                                            </div>
                                            <div className="font-mono text-[11px] text-muted-foreground">
                                                {row.supplier_code}
                                            </div>
                                        </TableCell>
                                        <TableCell className="min-w-[200px] max-w-[280px] whitespace-normal break-words">
                                            <div className="text-xs font-semibold text-foreground">
                                                {row.medicine_name}
                                            </div>
                                            <div className="font-mono text-[11px] text-muted-foreground">
                                                {row.batch_number} · ED{' '}
                                                {row.expired_at}
                                            </div>
                                            <div className="mt-0.5 text-[11px] leading-snug text-muted-foreground">
                                                {row.reason}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            <div className="text-xs font-bold text-foreground">
                                                {formatRupiah(
                                                    row.estimated_value,
                                                )}
                                            </div>
                                            <div className="text-[11px] text-muted-foreground">
                                                {row.quantity} {row.base_unit}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <span
                                                className={`inline-flex rounded-[6px] border px-2 py-0.5 text-[11px] font-semibold ${STATUS_BADGE[row.status]}`}
                                            >
                                                {row.status_label}
                                            </span>
                                        </TableCell>
                                        <TableCell className="text-xs">
                                            <div className="text-foreground">
                                                {row.requested_by}
                                            </div>
                                            {row.approved_by && (
                                                <div className="text-[11px] text-muted-foreground">
                                                    Disetujui: {row.approved_by}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex items-center justify-end gap-1.5">
                                                {canApprove &&
                                                    row.status === 'draft' && (
                                                        <>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                onClick={() =>
                                                                    router.post(
                                                                        returnApprove.url(
                                                                            row.id,
                                                                        ),
                                                                    )
                                                                }
                                                            >
                                                                <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                                                                Setujui
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    router.post(
                                                                        returnReject.url(
                                                                            row.id,
                                                                        ),
                                                                    )
                                                                }
                                                            >
                                                                <XCircle className="mr-1 h-3.5 w-3.5" />
                                                                Tolak
                                                            </Button>
                                                        </>
                                                    )}
                                                {canApprove &&
                                                    row.status !==
                                                        'rejected' && (
                                                        <Button
                                                            asChild
                                                            size="sm"
                                                            variant="outline"
                                                        >
                                                            <a
                                                                href={
                                                                    row.pdf_url
                                                                }
                                                                target="_blank"
                                                                rel="noreferrer"
                                                            >
                                                                <FileDown className="mr-1 h-3.5 w-3.5" />
                                                                PDF
                                                            </a>
                                                        </Button>
                                                    )}
                                                {!canApprove && (
                                                    <span className="text-[11px] text-muted-foreground">
                                                        Menunggu Apoteker
                                                    </span>
                                                )}
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>

            {/* Modal Draft Retur */}
            <Dialog open={openModal} onOpenChange={setOpenModal}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Ajukan Draft Retur Supplier</DialogTitle>
                        <DialogDescription>
                            Pilih batch yang masih berada dalam jendela retur
                            PBF. Stok baru akan terpotong setelah disetujui oleh
                            Apoteker.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitDraft} className="space-y-4">
                        <div className="min-w-0 space-y-1.5">
                            <Label htmlFor="medicine_batch_id">
                                Batch Eligible Return Window
                            </Label>
                            <select
                                id="medicine_batch_id"
                                value={form.data.medicine_batch_id}
                                onChange={(e) =>
                                    handleBatchChange(
                                        e.target.value
                                            ? Number(e.target.value)
                                            : '',
                                    )
                                }
                                className="h-10 w-full min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 text-sm"
                            >
                                <option value="">-- Pilih batch --</option>
                                {eligibleBatches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {b.is_return_urgent
                                            ? `[H-${b.days_to_return_deadline} URGENT] `
                                            : ''}
                                        {b.batch_number} · {b.medicine_name} (
                                        {b.supplier_code}, stok {b.current_qty})
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={form.errors.medicine_batch_id}
                            />
                            {selectedBatch && (
                                <div className="flex items-center justify-between rounded-[6px] border border-tier-warning-border bg-tier-warning-bg px-3 py-2 text-xs text-tier-warning-ink tabular-nums">
                                    <span className="inline-flex items-center gap-1.5 font-medium">
                                        <Clock className="h-3.5 w-3.5" />
                                        Batas retur:{' '}
                                        {selectedBatch.return_deadline} (H-
                                        {selectedBatch.days_to_return_deadline})
                                    </span>
                                    <span className="font-semibold">
                                        Estimasi:{' '}
                                        {formatRupiah(
                                            Number(form.data.quantity || 0) *
                                                selectedBatch.unit_price,
                                        )}
                                    </span>
                                </div>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="quantity">
                                Jumlah Diretur (
                                {selectedBatch?.base_unit ?? 'Unit'})
                            </Label>
                            <Input
                                id="quantity"
                                type="number"
                                min={1}
                                max={selectedBatch?.current_qty ?? 1000000}
                                value={form.data.quantity}
                                onChange={(e) =>
                                    form.setData(
                                        'quantity',
                                        e.target.value
                                            ? Number(e.target.value)
                                            : '',
                                    )
                                }
                                className="tabular-nums"
                                required
                            />
                            <InputError message={form.errors.quantity} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="reason">Alasan Retur</Label>
                            <Input
                                id="reason"
                                value={form.data.reason}
                                onChange={(e) =>
                                    form.setData('reason', e.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.reason} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpenModal(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Simpan Draft Retur
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

ReturnsIndex.layout = {
    breadcrumbs: [{ title: 'Retur Supplier (PBF)', href: returnsIndex().url }],
};
