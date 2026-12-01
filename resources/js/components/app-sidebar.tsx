import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid } from 'lucide-react';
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
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Command Center',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

export function AppSidebar() {
    const { auth, sidebarCounts } = usePage().props;
    const atRiskCount =
        (sidebarCounts?.expiredCount ?? 0) +
        (sidebarCounts?.criticalCount ?? 0);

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

            <SidebarContent>
                <NavMain items={mainNavItems} />

                {atRiskCount > 0 && (
                    <div className="mx-3 mt-4 rounded-lg border border-tier-critical-border bg-tier-critical-bg px-3 py-2.5 text-xs group-data-[collapsible=icon]:hidden">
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
