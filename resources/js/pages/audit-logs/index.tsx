import { Head, router } from '@inertiajs/react';
import {
    ChevronDown,
    ChevronUp,
    RotateCcw,
    Search,
    ShieldCheck,
} from 'lucide-react';
import { Fragment, useState } from 'react';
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
import { index as auditLogsIndex } from '@/routes/audit-logs';

interface AuditRow {
    id: number;
    created_at: string;
    user_name: string;
    user_role: string;
    action: string;
    auditable_type: string;
    auditable_id: number | null;
    description: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip_address: string;
}

interface Props {
    logs: AuditRow[];
    totalLogs: number;
    actions: string[];
    users: Array<{ id: number; name: string; role_label: string }>;
    filters: {
        action: string;
        user_id: number | '';
        search: string;
    };
}

export default function AuditLogsIndex({
    logs,
    totalLogs,
    actions,
    users,
    filters,
}: Props) {
    const [searchText, setSearchText] = useState(filters.search);
    const [expandedId, setExpandedId] = useState<number | null>(null);

    const applyFilters = (patch: Partial<Props['filters']>) => {
        const next = {
            action: filters.action,
            user_id: filters.user_id,
            search: searchText,
            ...patch,
        };

        const query: Record<string, string | number> = {};
        if (next.action !== '') query.action = next.action;
        if (next.user_id !== '') query.user_id = next.user_id;
        if (next.search.trim() !== '') query.search = next.search.trim();

        router.get(auditLogsIndex.url({ query }), {}, {
            preserveState: true,
            replace: true,
        });
    };

    const hasFilters =
        filters.action !== '' ||
        filters.user_id !== '' ||
        filters.search !== '';

    return (
        <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-5 p-4 md:p-6">
            <Head title="Global Audit Trail" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">
                        Global Audit Trail
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Jejak audit append-only seluruh aksi sensitif inventaris,
                        master data, dan perubahan peran. Khusus akses Apoteker.
                    </p>
                </div>
                <span className="inline-flex items-center gap-1.5 self-start rounded-[6px] border border-tier-safe-border bg-tier-safe-bg px-2.5 py-1 text-xs font-semibold text-tier-safe-ink sm:self-auto">
                    <ShieldCheck className="h-3.5 w-3.5" />
                    Khusus Apoteker · {totalLogs.toLocaleString('id-ID')} log
                    tercatat
                </span>
            </div>

            {/* Filters */}
            <div className="flex flex-col gap-3 rounded-[10px] border border-border bg-card p-3.5 lg:flex-row lg:items-center">
                <select
                    aria-label="Filter jenis aksi"
                    value={filters.action}
                    onChange={(e) => applyFilters({ action: e.target.value })}
                    className="h-9 w-full min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 font-mono text-xs text-foreground lg:w-60"
                >
                    <option value="">Semua Aksi Audit</option>
                    {actions.map((act) => (
                        <option key={act} value={act}>
                            {act}
                        </option>
                    ))}
                </select>

                <select
                    aria-label="Filter petugas"
                    value={filters.user_id}
                    onChange={(e) =>
                        applyFilters({
                            user_id: e.target.value
                                ? Number(e.target.value)
                                : '',
                        })
                    }
                    className="h-9 w-full min-w-0 max-w-full truncate rounded-[8px] border border-input bg-background px-3 text-sm text-foreground lg:w-56"
                >
                    <option value="">Semua Petugas</option>
                    {users.map((u) => (
                        <option key={u.id} value={u.id}>
                            {u.name} ({u.role_label})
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
                            placeholder="Cari deskripsi, aksi, entitas, atau alamat IP..."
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
                            router.get(auditLogsIndex.url());
                        }}
                    >
                        <RotateCcw className="mr-1.5 h-3.5 w-3.5" />
                        Reset
                    </Button>
                )}
            </div>

            {/* Table */}
            <div className="overflow-hidden rounded-[10px] border border-border bg-card">
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead>Timestamp</TableHead>
                                <TableHead>Petugas</TableHead>
                                <TableHead>Aksi</TableHead>
                                <TableHead>Deskripsi</TableHead>
                                <TableHead>Entitas</TableHead>
                                <TableHead>IP</TableHead>
                                <TableHead className="text-right">
                                    Payload
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {logs.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="py-12 text-center text-sm text-muted-foreground"
                                    >
                                        Tidak ada catatan audit yang cocok.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                logs.map((log) => {
                                    const hasDetails =
                                        log.old_values !== null ||
                                        log.new_values !== null;
                                    const isExpanded = expandedId === log.id;

                                    return (
                                        <Fragment key={log.id}>
                                            <TableRow>
                                                <TableCell className="font-mono text-xs whitespace-nowrap text-muted-foreground tabular-nums">
                                                    {log.created_at}
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap">
                                                    <div className="text-xs font-semibold text-foreground">
                                                        {log.user_name}
                                                    </div>
                                                    <div className="text-[11px] text-muted-foreground">
                                                        {log.user_role}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap">
                                                    <span className="rounded-[6px] border border-border bg-muted px-2 py-0.5 font-mono text-[11px] font-semibold text-foreground">
                                                        {log.action}
                                                    </span>
                                                </TableCell>
                                                <TableCell className="min-w-[260px] max-w-[420px] whitespace-normal break-words text-xs leading-relaxed text-foreground">
                                                    {log.description}
                                                </TableCell>
                                                <TableCell className="font-mono text-xs whitespace-nowrap text-muted-foreground">
                                                    {log.auditable_type}
                                                    {log.auditable_id
                                                        ? `#${log.auditable_id}`
                                                        : ''}
                                                </TableCell>
                                                <TableCell className="font-mono text-xs whitespace-nowrap text-muted-foreground">
                                                    {log.ip_address}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {hasDetails ? (
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                setExpandedId(
                                                                    isExpanded
                                                                        ? null
                                                                        : log.id,
                                                                )
                                                            }
                                                        >
                                                            {isExpanded ? (
                                                                <ChevronUp className="h-4 w-4" />
                                                            ) : (
                                                                <ChevronDown className="h-4 w-4" />
                                                            )}
                                                        </Button>
                                                    ) : (
                                                        <span className="text-xs text-muted-foreground">
                                                            —
                                                        </span>
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                            {isExpanded && (
                                                <TableRow
                                                    key={`${log.id}-detail`}
                                                    className="bg-muted/25 hover:bg-muted/25"
                                                >
                                                    <TableCell colSpan={7}>
                                                        <div className="grid gap-3 p-2 md:grid-cols-2">
                                                            {log.old_values && (
                                                                <div>
                                                                    <p className="mb-1 text-[11px] font-semibold text-muted-foreground">
                                                                        Old
                                                                        Values
                                                                    </p>
                                                                    <pre className="max-h-48 overflow-auto rounded-[6px] border border-border bg-background p-2.5 font-mono text-[11px] text-foreground">
                                                                        {JSON.stringify(
                                                                            log.old_values,
                                                                            null,
                                                                            2,
                                                                        )}
                                                                    </pre>
                                                                </div>
                                                            )}
                                                            {log.new_values && (
                                                                <div>
                                                                    <p className="mb-1 text-[11px] font-semibold text-muted-foreground">
                                                                        New
                                                                        Values
                                                                    </p>
                                                                    <pre className="max-h-48 overflow-auto rounded-[6px] border border-border bg-background p-2.5 font-mono text-[11px] text-foreground">
                                                                        {JSON.stringify(
                                                                            log.new_values,
                                                                            null,
                                                                            2,
                                                                        )}
                                                                    </pre>
                                                                </div>
                                                            )}
                                                        </div>
                                                    </TableCell>
                                                </TableRow>
                                            )}
                                        </Fragment>
                                    );
                                })
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </div>
    );
}

AuditLogsIndex.layout = {
    breadcrumbs: [{ title: 'Audit Trail', href: auditLogsIndex().url }],
};
