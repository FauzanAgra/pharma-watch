import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    FileDown,
    Flame,
    Image as ImageIcon,
    Lock,
    ShieldAlert,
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
    dispose as disposalExecute,
    index as disposalsIndex,
    quarantine as disposalQuarantine,
} from '@/routes/disposals';

interface DisposalRow {
    id: number;
    disposal_number: string;
    sku: string;
    medicine_name: string;
    base_unit: string;
    batch_number: string;
    supplier_name: string;
    location_code: string;
    expired_at: string;
    quantity: number;
    loss_value: number;
    status: 'quarantined' | 'disposed';
    status_label: string;
    disposal_method: string | null;
    witness_name: string | null;
    witness_role: string | null;
    notes: string | null;
    quarantined_by: string;
    approved_by: string | null;
    quarantined_at: string;
    disposed_at: string | null;
    has_evidence: boolean;
    evidence_url: string | null;
    pdf_url: string;
}

interface ExpiredCandidate {
    id: number;
    sku: string;
    medicine_name: string;
    base_unit: string;
    batch_number: string;
    location_code: string;
    supplier_code: string;
    current_qty: number;
    loss_value: number;
    expired_at: string;
    days_overdue: number;
}

interface Props {
    records: DisposalRow[];
    expiredCandidates: ExpiredCandidate[];
    canDispose: boolean;
}

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

export default function DisposalsIndex({
    records,
    expiredCandidates,
    canDispose,
}: Props) {
    const [activeDisposal, setActiveDisposal] = useState<DisposalRow | null>(
        null,
    );

    const form = useForm<{
        disposal_method: string;
        witness_name: string;
        witness_role: string;
        notes: string;
        evidence_photo: File | null;
    }>({
        disposal_method: 'Insinerasi Limbah Medis Pihak Ketiga (Berizin KLHK)',
        witness_name: 'dr. Hendra Wijaya',
        witness_role: 'Pengawas Dinkes / Saksi Internal',
        notes: '',
        evidence_photo: null,
    });

    const handleQuarantine = (batchId: number) => {
        router.post(disposalQuarantine.url(), {
            medicine_batch_id: batchId,
            notes: 'Batch expired dipindahkan ke Zona Karantina untuk persiapan pemusnahan',
        });
    };

    const submitDisposal = (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeDisposal) return;

        form.post(disposalExecute.url(activeDisposal.id), {
            forceFormData: true,
            onSuccess: () => {
                setActiveDisposal(null);
                form.reset('notes', 'evidence_photo');
            },
        });
    };

    const totalLoss = records.reduce((acc, r) => acc + r.loss_value, 0);
    const quarantinedCount = records.filter(
        (r) => r.status === 'quarantined',
    ).length;

    return (
        <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-6 p-4 md:p-6">
            <Head title="Karantina & Berita Acara Pemusnahan" />

            <div>
                <h1 className="text-2xl font-bold tracking-tight text-foreground">
                    Karantina & Pemusnahan Obat Expired
                </h1>
                <p className="mt-1 text-sm text-muted-foreground">
                    Alur isolasi batch kadaluarsa ke Zona Karantina (
                    <code className="font-mono text-xs">quarantine_move</code>),
                    eksekusi pemusnahan oleh Apoteker (
                    <code className="font-mono text-xs">disposal_out</code>),
                    dan cetak Berita Acara Pemusnahan PDF.
                </p>
            </div>

            {/* Summary Strip */}
            <div className="grid gap-3.5 sm:grid-cols-3">
                <div className="rounded-[10px] border border-border border-l-4 border-l-tier-expired-ink bg-card p-4">
                    <div className="text-xs font-semibold text-muted-foreground">
                        Batch Expired Belum Karantina
                    </div>
                    <div className="mt-2 text-2xl font-bold text-tier-expired-ink tabular-nums">
                        {expiredCandidates.length} batch
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Terkunci dari FEFO — segera pindahkan ke Zona Karantina
                    </p>
                </div>
                <div className="rounded-[10px] border border-border bg-card p-4">
                    <div className="text-xs font-semibold text-muted-foreground">
                        Dalam Zona Karantina
                    </div>
                    <div className="mt-2 text-2xl font-bold text-foreground tabular-nums">
                        {quarantinedCount} dokumen
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Menunggu eksekusi pemusnahan & saksi oleh Apoteker
                    </p>
                </div>
                <div className="rounded-[10px] border border-border bg-card p-4">
                    <div className="text-xs font-semibold text-muted-foreground">
                        Total Nilai Kerugian Tercatat
                    </div>
                    <div className="mt-2 text-2xl font-bold text-foreground tabular-nums">
                        {formatRupiah(totalLoss)}
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Batch tidak pernah di-hard-delete demi kepatuhan audit
                    </p>
                </div>
            </div>

            {/* Queue: Active Expired Batches awaiting Quarantine */}
            {expiredCandidates.length > 0 && (
                <div className="overflow-hidden rounded-[10px] border border-tier-expired-border bg-card">
                    <div className="flex items-center justify-between border-b border-tier-expired-border bg-tier-expired-bg/60 px-4 py-3">
                        <div className="flex items-center gap-2 text-sm font-semibold text-tier-expired-ink">
                            <AlertTriangle className="h-4 w-4" />
                            Batch Expired Aktif yang Perlu Segera Dikarantina (
                            {expiredCandidates.length})
                        </div>
                    </div>
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow className="bg-muted/30 hover:bg-muted/30">
                                    <TableHead>Obat & SKU</TableHead>
                                    <TableHead>Batch & Rak Saat Ini</TableHead>
                                    <TableHead>Tanggal ED</TableHead>
                                    <TableHead className="text-right">
                                        Stok & Nilai Kerugian
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Aksi
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {expiredCandidates.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell>
                                            <div className="text-xs font-semibold text-foreground">
                                                {item.medicine_name}
                                            </div>
                                            <div className="font-mono text-[11px] text-muted-foreground">
                                                {item.sku} ·{' '}
                                                {item.supplier_code}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <span className="font-mono text-xs font-semibold">
                                                {item.batch_number}
                                            </span>{' '}
                                            <span className="rounded-[4px] bg-muted px-1.5 py-0.5 font-mono text-[11px]">
                                                Rak {item.location_code}
                                            </span>
                                        </TableCell>
                                        <TableCell className="text-xs text-tier-expired-ink tabular-nums">
                                            <div className="font-semibold">
                                                {item.expired_at}
                                            </div>
                                            <div className="text-[11px]">
                                                Lewat {item.days_overdue} hari
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right text-xs tabular-nums">
                                            <div className="font-bold text-foreground">
                                                {formatRupiah(item.loss_value)}
                                            </div>
                                            <div className="text-[11px] text-muted-foreground">
                                                {item.current_qty}{' '}
                                                {item.base_unit}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="destructive"
                                                onClick={() =>
                                                    handleQuarantine(item.id)
                                                }
                                            >
                                                <Lock className="mr-1.5 h-3.5 w-3.5" />
                                                Pindah ke Karantina
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                </div>
            )}

            {/* Quarantine & Disposal Records Table */}
            <div className="overflow-hidden rounded-[10px] border border-border bg-card">
                <div className="flex items-center justify-between border-b border-border px-4 py-3">
                    <div className="flex items-center gap-2 text-sm font-semibold text-foreground">
                        <ShieldAlert className="h-4 w-4 text-primary" />
                        Daftar Dokumen Karantina & Berita Acara Pemusnahan
                    </div>
                </div>
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>No. BAP</TableHead>
                                <TableHead>Obat & Batch</TableHead>
                                <TableHead className="text-right">
                                    Qty & Kerugian
                                </TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Metode & Saksi</TableHead>
                                <TableHead className="text-right">
                                    Aksi
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {records.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="py-12 text-center text-sm text-muted-foreground"
                                    >
                                        Belum ada dokumen karantina atau
                                        pemusnahan.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                records.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell>
                                            <div className="font-mono text-xs font-bold text-foreground">
                                                {row.disposal_number}
                                            </div>
                                            <div className="text-[11px] text-muted-foreground tabular-nums">
                                                Karantina: {row.quarantined_at}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <div className="text-xs font-semibold text-foreground">
                                                {row.medicine_name}
                                            </div>
                                            <div className="font-mono text-[11px] text-muted-foreground">
                                                {row.batch_number} · Rak{' '}
                                                {row.location_code} · ED{' '}
                                                {row.expired_at}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            <div className="text-xs font-bold text-foreground">
                                                {formatRupiah(row.loss_value)}
                                            </div>
                                            <div className="text-[11px] text-muted-foreground">
                                                {row.quantity} {row.base_unit}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <span
                                                className={`inline-flex rounded-[6px] border px-2 py-0.5 text-[11px] font-semibold ${
                                                    row.status === 'disposed'
                                                        ? 'border-border bg-muted text-foreground'
                                                        : 'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink'
                                                }`}
                                            >
                                                {row.status_label}
                                            </span>
                                            {row.disposed_at && (
                                                <div className="mt-0.5 text-[10px] text-muted-foreground tabular-nums">
                                                    {row.disposed_at}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell className="min-w-[200px] max-w-[260px] whitespace-normal break-words text-xs">
                                            {row.disposal_method ? (
                                                <>
                                                    <div className="font-medium leading-snug text-foreground">
                                                        {row.disposal_method}
                                                    </div>
                                                    <div className="mt-0.5 text-[11px] leading-snug text-muted-foreground">
                                                        Saksi:{' '}
                                                        {row.witness_name} (
                                                        {row.witness_role})
                                                    </div>
                                                </>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    Menunggu eksekusi Apoteker
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex items-center justify-end gap-1.5">
                                                {canDispose &&
                                                    row.status ===
                                                        'quarantined' && (
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            onClick={() =>
                                                                setActiveDisposal(
                                                                    row,
                                                                )
                                                            }
                                                        >
                                                            <Flame className="mr-1 h-3.5 w-3.5" />
                                                            Musnahkan
                                                        </Button>
                                                    )}
                                                {row.has_evidence &&
                                                    row.evidence_url && (
                                                        <Button
                                                            asChild
                                                            size="sm"
                                                            variant="outline"
                                                        >
                                                            <a
                                                                href={
                                                                    row.evidence_url
                                                                }
                                                                target="_blank"
                                                                rel="noreferrer"
                                                            >
                                                                <ImageIcon className="mr-1 h-3.5 w-3.5" />
                                                                Bukti
                                                            </a>
                                                        </Button>
                                                    )}
                                                {canDispose && (
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <a
                                                            href={row.pdf_url}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                        >
                                                            <FileDown className="mr-1 h-3.5 w-3.5" />
                                                            BAP PDF
                                                        </a>
                                                    </Button>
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

            {/* Modal Execute Disposal */}
            <Dialog
                open={activeDisposal !== null}
                onOpenChange={(open) => !open && setActiveDisposal(null)}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            Eksekusi Pemusnahan{' '}
                            {activeDisposal?.disposal_number}
                        </DialogTitle>
                        <DialogDescription>
                            Stok batch{' '}
                            <strong className="font-mono">
                                {activeDisposal?.batch_number}
                            </strong>{' '}
                            ({activeDisposal?.quantity}{' '}
                            {activeDisposal?.base_unit}) akan dinolkan secara
                            atomik (`disposal_out`) dan berstatus Dimusnahkan.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitDisposal} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="disposal_method">
                                Metode Pemusnahan
                            </Label>
                            <Input
                                id="disposal_method"
                                value={form.data.disposal_method}
                                onChange={(e) =>
                                    form.setData(
                                        'disposal_method',
                                        e.target.value,
                                    )
                                }
                                required
                            />
                            <InputError message={form.errors.disposal_method} />
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="witness_name">Nama Saksi</Label>
                                <Input
                                    id="witness_name"
                                    value={form.data.witness_name}
                                    onChange={(e) =>
                                        form.setData(
                                            'witness_name',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.witness_name}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="witness_role">
                                    Jabatan / Instansi Saksi
                                </Label>
                                <Input
                                    id="witness_role"
                                    value={form.data.witness_role}
                                    onChange={(e) =>
                                        form.setData(
                                            'witness_role',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.witness_role}
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="evidence_photo">
                                Bukti Foto / Dokumen (Opsional · JPG/PNG/PDF
                                maks 5 MB)
                            </Label>
                            <Input
                                id="evidence_photo"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,.pdf"
                                onChange={(e) =>
                                    form.setData(
                                        'evidence_photo',
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                            />
                            <InputError message={form.errors.evidence_photo} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="notes">Catatan Berita Acara</Label>
                            <Input
                                id="notes"
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                                placeholder="Catatan tambahan pemusnahan"
                            />
                            <InputError message={form.errors.notes} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setActiveDisposal(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={form.processing}
                            >
                                Sahkan Pemusnahan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

DisposalsIndex.layout = {
    breadcrumbs: [
        { title: 'Karantina & Pemusnahan', href: disposalsIndex().url },
    ],
};
