import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, ShieldAlert } from 'lucide-react';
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
    index as storageLocationsIndex,
    store as storageLocationsStore,
    update as storageLocationsUpdate,
} from '@/routes/storage-locations';

type ZoneOption = {
    value: 'ambient' | 'cold_chain' | 'controlled' | 'quarantine';
    label: string;
    short_label: string;
};

type LocationRow = {
    id: number;
    code: string;
    name: string;
    zone: ZoneOption['value'];
    zone_label: string;
    zone_short_label: string;
    rack_group: string;
    grid_row: number;
    grid_col: number;
    max_capacity_units: number;
    temperature_range: string | null;
    is_active: boolean;
    occupied_batches_count: number;
    occupied_units: number;
    occupancy_pct: number;
};

type Props = {
    locations: LocationRow[];
    zones: ZoneOption[];
    filters: {
        zone: string;
        show_inactive: boolean;
    };
    canManage: boolean;
};

export default function StorageLocationsIndex({
    locations,
    zones,
    filters,
    canManage,
}: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<LocationRow | null>(null);

    const form = useForm({
        code: '',
        name: '',
        zone: 'ambient' as ZoneOption['value'],
        rack_group: 'Rak A',
        grid_row: 1,
        grid_col: 1,
        max_capacity_units: 200,
        temperature_range: '15–25°C',
        is_active: true,
    });

    const applyFilters = (next: Partial<Props['filters']>) => {
        router.get(
            storageLocationsIndex.url(),
            {
                zone: next.zone ?? filters.zone,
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
            zone: 'ambient',
            rack_group: 'Rak C',
            grid_row: 3,
            grid_col: 1,
            max_capacity_units: 200,
            temperature_range: '15–25°C',
            is_active: true,
        });
        setDialogOpen(true);
    };

    const openEdit = (loc: LocationRow) => {
        setEditing(loc);
        form.clearErrors();
        form.setData({
            code: loc.code,
            name: loc.name,
            zone: loc.zone,
            rack_group: loc.rack_group,
            grid_row: loc.grid_row,
            grid_col: loc.grid_col,
            max_capacity_units: loc.max_capacity_units,
            temperature_range: loc.temperature_range ?? '',
            is_active: loc.is_active,
        });
        setDialogOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.patch(storageLocationsUpdate.url(editing.id), {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });
        } else {
            form.post(storageLocationsStore.url(), {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });
        }
    };

    return (
        <>
            <Head title="Lokasi Rak 2D" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold tracking-tight text-foreground">
                            Master Lokasi Rak &amp; Zona Penyimpanan 2D
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Pengaturan sel rak, koordinat grid 2D heatmap,
                            rentang suhu, dan kapasitas maksimal unit
                        </p>
                    </div>

                    {canManage ? (
                        <Button
                            onClick={openCreate}
                            data-test="create-location-btn"
                        >
                            <Plus className="size-4" />
                            Tambah Lokasi Rak
                        </Button>
                    ) : (
                        <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-card px-3 py-1.5 text-xs font-medium text-muted-foreground">
                            <ShieldAlert className="size-3.5" />
                            Mode Lihat Saja · Pengelolaan Khusus Apoteker
                        </span>
                    )}
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-border bg-card p-3.5">
                    <div className="flex flex-wrap gap-1.5">
                        <Button
                            size="sm"
                            variant={filters.zone === '' ? 'default' : 'outline'}
                            onClick={() => applyFilters({ zone: '' })}
                        >
                            Semua Zona
                        </Button>
                        {zones.map((z) => (
                            <Button
                                key={z.value}
                                size="sm"
                                variant={
                                    filters.zone === z.value
                                        ? 'default'
                                        : 'outline'
                                }
                                onClick={() => applyFilters({ zone: z.value })}
                            >
                                {z.short_label}
                            </Button>
                        ))}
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
                </div>

                <div className="rounded-[10px] border border-border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>Kode Sel</TableHead>
                                <TableHead>Nama &amp; Grup Rak</TableHead>
                                <TableHead>Zona</TableHead>
                                <TableHead>Koordinat Grid</TableHead>
                                <TableHead>Suhu</TableHead>
                                <TableHead>Okupansi</TableHead>
                                <TableHead>Status</TableHead>
                                {canManage && (
                                    <TableHead className="text-right">
                                        Aksi
                                    </TableHead>
                                )}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {locations.map((loc) => (
                                <TableRow key={loc.id}>
                                    <TableCell className="font-mono text-xs font-semibold text-foreground">
                                        {loc.code}
                                    </TableCell>
                                    <TableCell>
                                        <div className="font-semibold text-foreground">
                                            {loc.name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {loc.rack_group}
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <span
                                            className={`inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium ${
                                                loc.zone === 'quarantine'
                                                    ? 'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink'
                                                    : loc.zone === 'cold_chain'
                                                      ? 'border-sky-200 bg-sky-50 text-sky-800'
                                                      : loc.zone ===
                                                          'controlled'
                                                        ? 'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink'
                                                        : 'border-border bg-muted/50 text-muted-foreground'
                                            }`}
                                        >
                                            {loc.zone_short_label}
                                        </span>
                                    </TableCell>
                                    <TableCell className="font-mono text-xs tabular-nums text-muted-foreground">
                                        B{loc.grid_row} · K{loc.grid_col}
                                    </TableCell>
                                    <TableCell className="text-xs text-muted-foreground tabular-nums">
                                        {loc.temperature_range ?? '—'}
                                    </TableCell>
                                    <TableCell className="min-w-[160px] tabular-nums">
                                        <div className="flex items-center justify-between text-xs">
                                            <span className="font-medium text-foreground">
                                                {loc.occupied_units} /{' '}
                                                {loc.max_capacity_units} unit
                                            </span>
                                            <span className="text-muted-foreground">
                                                {loc.occupancy_pct}%
                                            </span>
                                        </div>
                                        <div className="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                            <div
                                                className="h-full rounded-full bg-primary"
                                                style={{
                                                    width: `${loc.occupancy_pct}%`,
                                                }}
                                            />
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <span
                                            className={`inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-medium ${
                                                loc.is_active
                                                    ? 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink'
                                                    : 'border-border bg-muted text-muted-foreground'
                                            }`}
                                        >
                                            <span
                                                className={`size-1.5 rounded-full ${
                                                    loc.is_active
                                                        ? 'bg-tier-safe'
                                                        : 'bg-muted-foreground'
                                                }`}
                                            />
                                            {loc.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'}
                                        </span>
                                    </TableCell>
                                    {canManage && (
                                        <TableCell className="text-right">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => openEdit(loc)}
                                            >
                                                <Pencil className="size-3.5" />
                                                Ubah
                                            </Button>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="sm:max-w-[520px]">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? `Ubah Lokasi Rak (${editing.code})`
                                : 'Tambah Lokasi Rak 2D'}
                        </DialogTitle>
                        <DialogDescription>
                            Kombinasi zona, baris, dan kolom harus unik agar sel
                            rak tidak bertumpuk di 2D Shelf Heatmap.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="grid gap-4">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="loc-code">Kode Sel Rak</Label>
                                <Input
                                    id="loc-code"
                                    className="font-mono"
                                    value={form.data.code}
                                    onChange={(e) =>
                                        form.setData('code', e.target.value)
                                    }
                                    placeholder="C-01"
                                    required
                                />
                                <InputError message={form.errors.code} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="loc-group">Grup Rak</Label>
                                <Input
                                    id="loc-group"
                                    value={form.data.rack_group}
                                    onChange={(e) =>
                                        form.setData(
                                            'rack_group',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Rak C"
                                    required
                                />
                                <InputError message={form.errors.rack_group} />
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="loc-name">Nama Lokasi</Label>
                            <Input
                                id="loc-name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                placeholder="Rak Reguler C1 (Sirup Anak)"
                                required
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="loc-zone">Zona</Label>
                                <select
                                    id="loc-zone"
                                    value={form.data.zone}
                                    onChange={(e) =>
                                        form.setData(
                                            'zone',
                                            e.target
                                                .value as ZoneOption['value'],
                                        )
                                    }
                                    className="h-9 w-full min-w-0 max-w-full truncate rounded-md border border-input bg-card px-2.5 text-sm"
                                >
                                    {zones.map((z) => (
                                        <option key={z.value} value={z.value}>
                                            {z.short_label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={form.errors.zone} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="grid_row">Baris (Row)</Label>
                                <Input
                                    id="grid_row"
                                    type="number"
                                    min={1}
                                    max={20}
                                    className="tabular-nums"
                                    value={form.data.grid_row}
                                    onChange={(e) =>
                                        form.setData(
                                            'grid_row',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.grid_row} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="grid_col">Kolom (Col)</Label>
                                <Input
                                    id="grid_col"
                                    type="number"
                                    min={1}
                                    max={20}
                                    className="tabular-nums"
                                    value={form.data.grid_col}
                                    onChange={(e) =>
                                        form.setData(
                                            'grid_col',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.grid_col} />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="max_capacity_units">
                                    Kapasitas Maks (Unit)
                                </Label>
                                <Input
                                    id="max_capacity_units"
                                    type="number"
                                    min={1}
                                    className="tabular-nums"
                                    value={form.data.max_capacity_units}
                                    onChange={(e) =>
                                        form.setData(
                                            'max_capacity_units',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.max_capacity_units}
                                />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="temperature_range">
                                    Rentang Suhu
                                </Label>
                                <Input
                                    id="temperature_range"
                                    value={form.data.temperature_range}
                                    onChange={(e) =>
                                        form.setData(
                                            'temperature_range',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="15–25°C / 2–8°C"
                                />
                                <InputError
                                    message={form.errors.temperature_range}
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
                                Status Lokasi Aktif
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
                                    : 'Simpan Lokasi'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

StorageLocationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Lokasi Rak 2D',
            href: storageLocationsIndex(),
        },
    ],
};
