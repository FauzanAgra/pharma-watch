import { Link, usePage } from '@inertiajs/react';
import {
    ArrowUpFromLine,
    BookOpenCheck,
    FilePlus2,
    Flame,
    Grid2x2,
    LayoutGrid,
    LineChart,
    Pill,
    Radar,
    ShieldCheck,
    Truck,
    Undo2,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { DemoRoleSwitcher } from '@/components/demo-role-switcher';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as auditLogsIndex } from '@/routes/audit-logs';
import { index as dispensingIndex } from '@/routes/dispensing';
import { index as disposalsIndex } from '@/routes/disposals';
import { index as expiryRadarIndex } from '@/routes/expiry-radar';
import { index as medicinesIndex } from '@/routes/medicines';
import { index as priceIntelligenceIndex } from '@/routes/price-intelligence';
import { index as receivingIndex } from '@/routes/receiving';
import { index as returnsIndex } from '@/routes/returns';
import { index as stockCardIndex } from '@/routes/stock-card';
import { index as storageLocationsIndex } from '@/routes/storage-locations';
import { index as suppliersIndex } from '@/routes/suppliers';
import type { NavItem } from '@/types';

const operationalNavItems: NavItem[] = [
    {
        title: 'Command Center',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Expiry Radar',
        href: expiryRadarIndex(),
        icon: Radar,
    },
    {
        title: 'Penerimaan & AI OCR',
        href: receivingIndex(),
        icon: FilePlus2,
    },
    {
        title: 'Pengeluaran FEFO',
        href: dispensingIndex(),
        icon: ArrowUpFromLine,
    },
    {
        title: 'Retur Supplier (PBF)',
        href: returnsIndex(),
        icon: Undo2,
    },
    {
        title: 'Karantina & Pemusnahan',
        href: disposalsIndex(),
        icon: Flame,
    },
];

const masterNavItems: NavItem[] = [
    {
        title: 'Master Obat (SKU)',
        href: medicinesIndex(),
        icon: Pill,
    },
    {
        title: 'Supplier (PBF)',
        href: suppliersIndex(),
        icon: Truck,
    },
    {
        title: 'Lokasi Rak 2D',
        href: storageLocationsIndex(),
        icon: Grid2x2,
    },
];

export function AppSidebar() {
    const { auth, sidebarCounts } = usePage().props;
    const atRiskCount =
        (sidebarCounts?.expiredCount ?? 0) +
        (sidebarCounts?.criticalCount ?? 0);

    const ledgerAuditNavItems: NavItem[] = [
        {
            title: 'Kartu Stok Digital',
            href: stockCardIndex(),
            icon: BookOpenCheck,
        },
        {
            title: 'Intelijen Harga PBF',
            href: priceIntelligenceIndex(),
            icon: LineChart,
        },
        ...(auth.user?.is_pharmacist
            ? [
                  {
                      title: 'Audit Trail',
                      href: auditLogsIndex(),
                      icon: ShieldCheck,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-3">
                <NavMain label="Operasional" items={operationalNavItems} />
                <NavMain
                    label="Inventaris & Audit"
                    items={ledgerAuditNavItems}
                />
                <NavMain label="Master Data" items={masterNavItems} />

                {atRiskCount > 0 && (
                    <div className="mx-3 mt-2 rounded-lg border border-tier-critical-border bg-tier-critical-bg px-3 py-2.5 text-xs group-data-[collapsible=icon]:hidden">
                        <div className="flex items-center justify-between font-semibold text-tier-critical-ink">
                            <span>Batch Berisiko (&lt; 6 Bln)</span>
                            <span className="tabular-nums">{atRiskCount}</span>
                        </div>
                        <p className="mt-1 text-[11px] text-muted-foreground tabular-nums">
                            {sidebarCounts.expiredCount} expired ·{' '}
                            {sidebarCounts.returnDeadlineCount} batas retur
                            terdekat
                        </p>
                    </div>
                )}
            </SidebarContent>

            <SidebarFooter className="gap-2">
                {auth.user && (
                    <div className="px-2 text-[11px] font-medium text-muted-foreground group-data-[collapsible=icon]:hidden">
                        Peran aktif:{' '}
                        <span className="font-semibold text-foreground">
                            {auth.user.role_label}
                        </span>
                    </div>
                )}
                <DemoRoleSwitcher variant="sidebar" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
