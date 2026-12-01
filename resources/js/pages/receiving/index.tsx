import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, FilePlus2, Search, Sparkles } from 'lucide-react';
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
    create as receivingCreate,
    index as receivingIndex,
} from '@/routes/receiving';

type ReceiptRow = {
    id: number;
    receipt_number: string;
    invoice_number: string;
    supplier_name: string;
    supplier_code: string;
    received_by_name: string;
    received_at: string;
    invoice_date: string;
    total_amount: number;
    input_method: 'manual' | 'ai_ocr' | 'demo_sample';
    input_method_label: string;
    batches_count: number;
    has_invoice_file: boolean;
    invoice_url: string | null;
};

type SupplierOption = {
    id: number;
    code: string;
    name: string;
};

type Props = {
    receipts: ReceiptRow[];
    suppliers: SupplierOption[];
    filters: {
        search: string;
        supplier_id: string | number;
    };
};

function formatRp(value: number): string {
    return 'Rp ' + Math.round(value).toLocaleString('id-ID');
}

export default function ReceivingIndex({
    receipts,
    suppliers,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search);

    const applyFilters = (next: Partial<Props['filters']>) => {
        router.get(
            receivingIndex.url(),
            {
                search: next.search ?? search,
                supplier_id: next.supplier_id ?? filters.supplier_id,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Penerimaan Faktur" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold tracking-tight text-foreground">
                            Riwayat Penerimaan Faktur (Goods Receipt)
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Pencatatan penerimaan multi-batch dari PBF lengkap
                            dengan pelacakan petugas penginput dan metode input
                        </p>
                    </div>

                    <Button asChild data-test="new-receiving-btn">
                        <Link href={receivingCreate()}>
                            <FilePlus2 className="size-4" />
                            Terima Faktur / AI Scan
                        </Link>
                    </Button>
                </div>

                <div className="rounded-[10px] border border-border bg-card p-4">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilters({ search });
                        }}
                        className="flex flex-wrap items-center gap-3"
                    >
                        <div className="relative min-w-[240px] flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari no. dokumen GR, no. faktur PBF, atau supplier..."
                                className="pl-9"
                            />
                        </div>

                        <select
                            value={String(filters.supplier_id)}
                            onChange={(e) =>
                                applyFilters({ supplier_id: e.target.value })
                            }
                            aria-label="Filter Supplier"
                            className="h-9 min-w-0 max-w-full truncate rounded-md border border-input bg-card px-3 text-sm text-foreground"
                        >
                            <option value="">Semua Supplier (PBF)</option>
                            {suppliers.map((sup) => (
                                <option key={sup.id} value={sup.id}>
                                    {sup.code} — {sup.name}
                                </option>
                            ))}
                        </select>

                        <Button type="submit" variant="secondary" size="sm">
                            Cari
                        </Button>
                    </form>
                </div>

                <div className="rounded-[10px] border border-border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>No. Dokumen</TableHead>
                                <TableHead>No. Faktur PBF</TableHead>
                                <TableHead>Supplier</TableHead>
                                <TableHead>Tanggal Terima</TableHead>
                                <TableHead>Metode</TableHead>
                                <TableHead>Penginput (PIC)</TableHead>
                                <TableHead className="text-right">
                                    Batch
                                </TableHead>
                                <TableHead className="text-right">
                                    Total Nilai
                                </TableHead>
                                <TableHead className="text-right">
                                    Bukti
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {receipts.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={9}
                                        className="py-10 text-center text-muted-foreground"
                                    >
                                        Belum ada riwayat penerimaan faktur yang
                                        cocok dengan filter.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                receipts.map((r) => (
                                    <TableRow key={r.id}>
                                        <TableCell className="font-mono text-xs font-semibold text-foreground">
                                            {r.receipt_number}
                                        </TableCell>
                                        <TableCell className="font-mono text-xs text-muted-foreground">
                                            {r.invoice_number}
                                        </TableCell>
                                        <TableCell>
                                            <div className="font-medium text-foreground">
                                                {r.supplier_name}
                                            </div>
                                            <div className="font-mono text-[11px] text-muted-foreground">
                                                {r.supplier_code} · Faktur{' '}
                                                {r.invoice_date}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-xs text-muted-foreground tabular-nums">
                                            {r.received_at}
                                        </TableCell>
                                        <TableCell>
                                            <span
                                                className={`inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium ${
                                                    r.input_method === 'ai_ocr'
                                                        ? 'border-primary/25 bg-primary-soft text-primary'
                                                        : r.input_method ===
                                                            'demo_sample'
                                                          ? 'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink'
                                                          : 'border-border bg-muted/50 text-muted-foreground'
                                                }`}
                                            >
                                                {r.input_method !==
                                                    'manual' && (
                                                    <Sparkles className="size-3" />
                                                )}
                                                {r.input_method_label}
                                            </span>
                                        </TableCell>
                                        <TableCell className="text-xs font-medium text-foreground">
                                            {r.received_by_name}
                                        </TableCell>
                                        <TableCell className="text-right text-xs font-semibold tabular-nums">
                                            {r.batches_count} item
                                        </TableCell>
                                        <TableCell className="text-right font-semibold tabular-nums">
                                            {formatRp(r.total_amount)}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {r.has_invoice_file &&
                                            r.invoice_url ? (
                                                <a
                                                    href={r.invoice_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                                                >
                                                    Berkas
                                                    <ExternalLink className="size-3" />
                                                </a>
                                            ) : (
                                                <span className="text-xs text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </>
    );
}

ReceivingIndex.layout = {
    breadcrumbs: [
        {
            title: 'Penerimaan Faktur',
            href: receivingIndex(),
        },
    ],
};
