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
    index as medicinesIndex,
    store as medicinesStore,
    update as medicinesUpdate,
} from '@/routes/medicines';

type LocationOption = {
    id: number;
    code: string;
    name: string;
    zone: string;
};

type MedicineRow = {
    id: number;
    sku: string;
    name: string;
    generic_name: string | null;
    category: string;
    dosage_form: string;
    base_unit: string;
    min_stock_threshold: number;
    storage_requirement: 'ambient' | 'cold_chain' | 'controlled';
    storage_requirement_label: string;
    default_location_id: number | null;
    default_location: { id: number; code: string; name: string } | null;
    active_batches_count: number;
    active_stock_qty: number;
    is_active: boolean;
};

type Props = {
    medicines: MedicineRow[];
    categories: string[];
    locations: LocationOption[];
    filters: {
        search: string;
        category: string;
        show_inactive: boolean;
    };
    canManage: boolean;
};

export default function MedicinesIndex({
    medicines,
    categories,
    locations,
    filters,
    canManage,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<MedicineRow | null>(null);

    const form = useForm({
        sku: '',
        name: '',
        generic_name: '',
        category: 'Analgesik',
        dosage_form: 'Tablet',
        base_unit: 'Strip',
        min_stock_threshold: 20,
        storage_requirement: 'ambient' as
            | 'ambient'
            | 'cold_chain'
            | 'controlled',
        default_location_id: '' as string | number,
        is_active: true,
    });

    const applyFilters = (next: Partial<Props['filters']>) => {
        router.get(
            medicinesIndex.url(),
            {
                search: next.search ?? search,
                category: next.category ?? filters.category,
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
            sku: '',
            name: '',
            generic_name: '',
            category: categories[0] ?? 'Analgesik',
            dosage_form: 'Tablet',
            base_unit: 'Strip',
            min_stock_threshold: 20,
            storage_requirement: 'ambient',
            default_location_id: locations[0]?.id ?? '',
            is_active: true,
        });
        setDialogOpen(true);
    };

    const openEdit = (med: MedicineRow) => {
        setEditing(med);
        form.clearErrors();
        form.setData({
            sku: med.sku,
            name: med.name,
            generic_name: med.generic_name ?? '',
            category: med.category,
            dosage_form: med.dosage_form,
            base_unit: med.base_unit,
            min_stock_threshold: med.min_stock_threshold,
            storage_requirement: med.storage_requirement,
            default_location_id: med.default_location_id ?? '',
            is_active: med.is_active,
        });
        setDialogOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        const payload = {
            ...form.data,
            default_location_id:
                form.data.default_location_id === ''
                    ? null
                    : Number(form.data.default_location_id),
        };
        form.transform(() => payload);

        if (editing) {
            form.patch(medicinesUpdate.url(editing.id), {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });
        } else {
            form.post(medicinesStore.url(), {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });
        }
    };

    return (
        <>
            <Head title="Master Obat (SKU)" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold tracking-tight text-foreground">
                            Master Obat (SKU)
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Katalog SKU obat terpisah dari stok batch beserta
                            syarat suhu penyimpanan dan rak default
                        </p>
                    </div>

                    {canManage ? (
                        <Button
                            onClick={openCreate}
                            data-test="create-medicine-btn"
                        >
                            <Plus className="size-4" />
                            Tambah Obat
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
                                placeholder="Cari nama obat, generik, atau SKU..."
                                className="pl-9"
                            />
                        </div>

                        <select
                            value={filters.category}
                            onChange={(e) =>
                                applyFilters({ category: e.target.value })
                            }
                            aria-label="Filter Kategori"
                            className="h-9 min-w-0 max-w-full truncate rounded-md border border-input bg-card px-3 text-sm text-foreground"
                        >
                            <option value="">Semua Kategori</option>
                            {categories.map((cat) => (
                                <option key={cat} value={cat}>
                                    {cat}
                                </option>
                            ))}
                        </select>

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
                                <TableHead>SKU</TableHead>
                                <TableHead>Nama Obat &amp; Generik</TableHead>
                                <TableHead>Kategori</TableHead>
                                <TableHead>Sediaan / Satuan</TableHead>
                                <TableHead>Penyimpanan</TableHead>
                                <TableHead>Rak Default</TableHead>
                                <TableHead className="text-right">
                                    Stok Aktif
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
                            {medicines.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={canManage ? 9 : 8}
                                        className="py-10 text-center text-muted-foreground"
                                    >
                                        Tidak ada data obat yang sesuai dengan
                                        filter.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                medicines.map((med) => {
                                    const isLowStock =
                                        med.active_stock_qty <
                                        med.min_stock_threshold;
                                    return (
                                        <TableRow key={med.id}>
                                            <TableCell className="font-mono text-xs font-medium text-muted-foreground">
                                                {med.sku}
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-semibold text-foreground">
                                                    {med.name}
                                                </div>
                                                {med.generic_name && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {med.generic_name}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-xs text-foreground">
                                                {med.category}
                                            </TableCell>
                                            <TableCell className="text-xs text-muted-foreground">
                                                {med.dosage_form} ·{' '}
                                                <span className="font-medium text-foreground">
                                                    {med.base_unit}
                                                </span>
                                            </TableCell>
                                            <TableCell>
                                                <span
                                                    className={`inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium ${
                                                        med.storage_requirement ===
                                                        'cold_chain'
                                                            ? 'border-sky-200 bg-sky-50 text-sky-800'
                                                            : med.storage_requirement ===
                                                                'controlled'
                                                              ? 'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink'
                                                              : 'border-border bg-muted/50 text-muted-foreground'
                                                    }`}
                                                >
                                                    {
                                                        med.storage_requirement_label
                                                    }
                                                </span>
                                            </TableCell>
                                            <TableCell className="font-mono text-xs">
                                                {med.default_location
                                                    ? med.default_location.code
                                                    : '—'}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                <div
                                                    className={`font-semibold ${
                                                        isLowStock
                                                            ? 'text-tier-critical-ink'
                                                            : 'text-foreground'
                                                    }`}
                                                >
                                                    {med.active_stock_qty.toLocaleString(
                                                        'id-ID',
                                                    )}{' '}
                                                    {med.base_unit}
                                                </div>
                                                <div className="text-[11px] text-muted-foreground">
                                                    {med.active_batches_count}{' '}
                                                    batch · min{' '}
                                                    {med.min_stock_threshold}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-medium ${
                                                        med.is_active
                                                            ? 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink'
                                                            : 'border-border bg-muted text-muted-foreground'
                                                    }`}
                                                >
                                                    <span
                                                        className={`size-1.5 rounded-full ${
                                                            med.is_active
                                                                ? 'bg-tier-safe'
                                                                : 'bg-muted-foreground'
                                                        }`}
                                                    />
                                                    {med.is_active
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
                                                            openEdit(med)
                                                        }
                                                    >
                                                        <Pencil className="size-3.5" />
                                                        Ubah
                                                    </Button>
                                                </TableCell>
                                            )}
                                        </TableRow>
                                    );
                                })
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="sm:max-w-[580px]">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? `Ubah Master Obat (${editing.sku})`
                                : 'Tambah Master Obat (SKU)'}
                        </DialogTitle>
                        <DialogDescription>
                            Kelola identitas SKU obat. Stok riil dan tanggal
                            kadaluarsa dicatat melalui penerimaan batch.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="grid gap-4">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="sku">Kode SKU</Label>
                                <Input
                                    id="sku"
                                    className="font-mono"
                                    value={form.data.sku}
                                    onChange={(e) =>
                                        form.setData('sku', e.target.value)
                                    }
                                    placeholder="OBT-PCM500"
                                    required
                                />
                                <InputError message={form.errors.sku} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="category">Kategori</Label>
                                <Input
                                    id="category"
                                    value={form.data.category}
                                    onChange={(e) =>
                                        form.setData('category', e.target.value)
                                    }
                                    placeholder="Analgesik / Antibiotik"
                                    required
                                />
                                <InputError message={form.errors.category} />
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="name">Nama Obat</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                placeholder="Paracetamol 500mg"
                                required
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="generic_name">
                                Nama Generik / Zat Aktif
                            </Label>
                            <Input
                                id="generic_name"
                                value={form.data.generic_name}
                                onChange={(e) =>
                                    form.setData('generic_name', e.target.value)
                                }
                                placeholder="Paracetamol"
                            />
                            <InputError message={form.errors.generic_name} />
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div className="grid gap-1.5">
                                <Label htmlFor="dosage_form">Sediaan</Label>
                                <Input
                                    id="dosage_form"
                                    value={form.data.dosage_form}
                                    onChange={(e) =>
                                        form.setData(
                                            'dosage_form',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Tablet"
                                    required
                                />
                                <InputError message={form.errors.dosage_form} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="base_unit">Satuan Utama</Label>
                                <Input
                                    id="base_unit"
                                    value={form.data.base_unit}
                                    onChange={(e) =>
                                        form.setData(
                                            'base_unit',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Strip / Botol"
                                    required
                                />
                                <InputError message={form.errors.base_unit} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="min_stock_threshold">
                                    Stok Min.
                                </Label>
                                <Input
                                    id="min_stock_threshold"
                                    type="number"
                                    min={0}
                                    className="tabular-nums"
                                    value={form.data.min_stock_threshold}
                                    onChange={(e) =>
                                        form.setData(
                                            'min_stock_threshold',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.min_stock_threshold}
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="storage_requirement">
                                    Syarat Penyimpanan
                                </Label>
                                <select
                                    id="storage_requirement"
                                    value={form.data.storage_requirement}
                                    onChange={(e) =>
                                        form.setData(
                                            'storage_requirement',
                                            e.target.value as
                                                | 'ambient'
                                                | 'cold_chain'
                                                | 'controlled',
                                        )
                                    }
                                    className="h-9 w-full min-w-0 max-w-full truncate rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="ambient">
                                        Rak Reguler (15–25°C)
                                    </option>
                                    <option value="cold_chain">
                                        Kulkas Cold Chain (2–8°C)
                                    </option>
                                    <option value="controlled">
                                        Lemari Khusus (Psikotropika)
                                    </option>
                                </select>
                                <InputError
                                    message={form.errors.storage_requirement}
                                />
                            </div>

                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="default_location_id">
                                    Rak Default
                                </Label>
                                <select
                                    id="default_location_id"
                                    value={form.data.default_location_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'default_location_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-9 w-full min-w-0 max-w-full truncate rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">Belum ditentukan</option>
                                    {locations.map((loc) => (
                                        <option key={loc.id} value={loc.id}>
                                            {loc.code} — {loc.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={form.errors.default_location_id}
                                />
                            </div>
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
                                Status SKU Aktif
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
                                {editing ? 'Simpan Perubahan' : 'Simpan Obat'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

MedicinesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Master Obat (SKU)',
            href: medicinesIndex(),
        },
    ],
};
