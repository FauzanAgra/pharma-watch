import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Search, ShieldAlert } from 'lucide-react';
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
    index as suppliersIndex,
    store as suppliersStore,
    update as suppliersUpdate,
} from '@/routes/suppliers';

type SupplierRow = {
    id: number;
    code: string;
    name: string;
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    return_window_days: number;
    notes: string | null;
    is_active: boolean;
    goods_receipts_count: number;
    batches_count: number;
};

type Props = {
    suppliers: SupplierRow[];
    filters: {
        search: string;
        show_inactive: boolean;
    };
    canManage: boolean;
};

export default function SuppliersIndex({
    suppliers,
    filters,
    canManage,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<SupplierRow | null>(null);

    const form = useForm({
        code: '',
        name: '',
        contact_person: '',
        phone: '',
        email: '',
        address: '',
        return_window_days: 90,
        notes: '',
        is_active: true,
    });

    const applyFilters = (next: Partial<Props['filters']>) => {
        router.get(
            suppliersIndex.url(),
            {
                search: next.search ?? search,
                show_inactive:
                    (next.show_inactive ?? filters.show_inactive) ? '1' : '',
            },
            { preserveState: true, replace: true },
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.clearErrors();
        form.setData({
            code: '',
            name: '',
            contact_person: '',
            phone: '',
            email: '',
            address: '',
            return_window_days: 90,
            notes: '',
            is_active: true,
        });
        setDialogOpen(true);
    };

    const openEdit = (sup: SupplierRow) => {
        setEditing(sup);
        form.clearErrors();
        form.setData({
            code: sup.code,
            name: sup.name,
            contact_person: sup.contact_person ?? '',
            phone: sup.phone ?? '',
            email: sup.email ?? '',
            address: sup.address ?? '',
            return_window_days: sup.return_window_days,
            notes: sup.notes ?? '',
            is_active: sup.is_active,
        });
        setDialogOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.patch(suppliersUpdate.url(editing.id), {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });
        } else {
            form.post(suppliersStore.url(), {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });
        }
    };

    return (
        <>
            <Head title="Supplier (PBF)" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold tracking-tight text-foreground">
                            Master Supplier (PBF) &amp; Aturan Retur
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Kelola distributor farmasi beserta batas hari
                            pengajuan retur sebelum kadaluarsa (return window)
                        </p>
                    </div>

                    {canManage ? (
                        <Button
                            onClick={openCreate}
                            data-test="create-supplier-btn"
                        >
                            <Plus className="size-4" />
                            Tambah Supplier
                        </Button>
                    ) : (
                        <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-card px-3 py-1.5 text-xs font-medium text-muted-foreground">
                            <ShieldAlert className="size-3.5" />
                            Mode Lihat Saja · Pengelolaan Khusus Apoteker
                        </span>
                    )}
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
                                placeholder="Cari nama PBF, kode, atau nama PIC..."
                                className="pl-9"
                            />
                        </div>

                        <label className="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-muted-foreground">
                            <input
                                type="checkbox"
                                checked={filters.show_inactive}
                                onChange={(e) =>
                                    applyFilters({
                                        show_inactive: e.target.checked,
                                    })
                                }
                                className="rounded border-border"
                            />
                            Tampilkan Nonaktif
                        </label>

                        <Button type="submit" variant="secondary" size="sm">
                            Cari
                        </Button>
                    </form>
                </div>

                <div className="rounded-[10px] border border-border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>Kode PBF</TableHead>
                                <TableHead>Nama Distributor</TableHead>
                                <TableHead>PIC &amp; Kontak</TableHead>
                                <TableHead>Batas Retur ED</TableHead>
                                <TableHead className="text-right">
                                    Riwayat Transaksi
                                </TableHead>
                                <TableHead>Status</TableHead>
                                {canManage && (
                                    <TableHead className="text-right">
                                        Aksi
                                    </TableHead>
                                )}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {suppliers.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={canManage ? 7 : 6}
                                        className="py-10 text-center text-muted-foreground"
                                    >
                                        Tidak ada data supplier yang ditemukan.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                suppliers.map((sup) => (
                                    <TableRow key={sup.id}>
                                        <TableCell className="font-mono text-xs font-semibold text-muted-foreground">
                                            {sup.code}
                                        </TableCell>
                                        <TableCell>
                                            <div className="font-semibold text-foreground">
                                                {sup.name}
                                            </div>
                                            {sup.address && (
                                                <div className="max-w-xs truncate text-xs text-muted-foreground">
                                                    {sup.address}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-xs">
                                            <div className="font-medium text-foreground">
                                                {sup.contact_person ?? '—'}
                                            </div>
                                            <div className="text-muted-foreground tabular-nums">
                                                {sup.phone ?? sup.email ?? '—'}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <span className="inline-flex items-center rounded-md border border-primary/20 bg-primary-soft px-2.5 py-0.5 text-xs font-semibold text-primary tabular-nums">
                                                H-{sup.return_window_days} hari
                                            </span>
                                        </TableCell>
                                        <TableCell className="text-right text-xs tabular-nums">
                                            <div className="font-semibold text-foreground">
                                                {sup.goods_receipts_count}{' '}
                                                faktur
                                            </div>
                                            <div className="text-muted-foreground">
                                                {sup.batches_count} batch
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <span
                                                className={`inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-medium ${
                                                    sup.is_active
                                                        ? 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink'
                                                        : 'border-border bg-muted text-muted-foreground'
                                                }`}
                                            >
                                                <span
                                                    className={`size-1.5 rounded-full ${
                                                        sup.is_active
                                                            ? 'bg-tier-safe'
                                                            : 'bg-muted-foreground'
                                                    }`}
                                                />
                                                {sup.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                            </span>
                                        </TableCell>
                                        {canManage && (
                                            <TableCell className="text-right">
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        openEdit(sup)
                                                    }
                                                >
                                                    <Pencil className="size-3.5" />
                                                    Ubah
                                                </Button>
                                            </TableCell>
                                        )}
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="sm:max-w-[520px]">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? `Ubah Supplier (${editing.code})`
                                : 'Tambah Supplier (PBF)'}
                        </DialogTitle>
                        <DialogDescription>
                            Aturan batas retur (H-N hari) dipakai sistem untuk
                            menghitung countdown deadline retur di Dashboard dan
                            Expiry Radar.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="grid gap-4">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="code">Kode PBF</Label>
                                <Input
                                    id="code"
                                    className="font-mono"
                                    value={form.data.code}
                                    onChange={(e) =>
                                        form.setData('code', e.target.value)
                                    }
                                    placeholder="PBF-KF"
                                    required
                                />
                                <InputError message={form.errors.code} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="return_window_days">
                                    Batas Retur (Hari Sebelum ED)
                                </Label>
                                <Input
                                    id="return_window_days"
                                    type="number"
                                    min={1}
                                    max={365}
                                    className="tabular-nums"
                                    value={form.data.return_window_days}
                                    onChange={(e) =>
                                        form.setData(
                                            'return_window_days',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.return_window_days}
                                />
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="name">Nama Perusahaan PBF</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                placeholder="PT Kimia Farma Trading & Distribution"
                                required
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="contact_person">Nama PIC</Label>
                                <Input
                                    id="contact_person"
                                    value={form.data.contact_person}
                                    onChange={(e) =>
                                        form.setData(
                                            'contact_person',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.contact_person}
                                />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="phone">Telepon / WA</Label>
                                <Input
                                    id="phone"
                                    value={form.data.phone}
                                    onChange={(e) =>
                                        form.setData('phone', e.target.value)
                                    }
                                />
                                <InputError message={form.errors.phone} />
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="email">Email PBF</Label>
                            <Input
                                id="email"
                                type="email"
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                            />
                            <InputError message={form.errors.email} />
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="address">Alamat</Label>
                            <Input
                                id="address"
                                value={form.data.address}
                                onChange={(e) =>
                                    form.setData('address', e.target.value)
                                }
                            />
                            <InputError message={form.errors.address} />
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="notes">Catatan Syarat Retur</Label>
                            <Input
                                id="notes"
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                            />
                            <InputError message={form.errors.notes} />
                        </div>

                        {editing && (
                            <label className="inline-flex cursor-pointer items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_active}
                                    onChange={(e) =>
                                        form.setData(
                                            'is_active',
                                            e.target.checked,
                                        )
                                    }
                                />
                                Status Supplier Aktif
                            </label>
                        )}

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => setDialogOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {editing
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Supplier'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

SuppliersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Supplier (PBF)',
            href: suppliersIndex(),
        },
    ],
};
