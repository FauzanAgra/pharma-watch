import { router, usePage } from '@inertiajs/react';
import { ShieldCheck, Warehouse } from 'lucide-react';
import { useState } from 'react';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { switchRole } from '@/routes/demo';
import type { UserRole } from '@/types/auth';

type Props = {
    variant?: 'login' | 'sidebar';
};

export function DemoRoleSwitcher({ variant = 'sidebar' }: Props) {
    const { auth, demoMode } = usePage().props;
    const [processingRole, setProcessingRole] = useState<UserRole | null>(null);

    if (!demoMode) {
        return null;
    }

    const activeRole = auth.user?.role ?? null;

    const handleSwitch = (role: UserRole) => {
        if (processingRole || activeRole === role) {
            return;
        }

        setProcessingRole(role);
        router.post(
            switchRole.url(),
            { role },
            {
                preserveScroll: true,
                onFinish: () => setProcessingRole(null),
            },
        );
    };

    if (variant === 'login') {
        return (
            <div className="rounded-[10px] border border-border bg-card p-4">
                <div className="mb-3 flex items-center justify-between gap-2">
                    <div>
                        <p className="text-xs font-semibold text-foreground">
                            Mode Demo Portofolio (1-Klik)
                        </p>
                        <p className="text-xs text-muted-foreground">
                            Coba langsung seluruh fitur tanpa mengetik password
                        </p>
                    </div>
                    <span className="inline-flex items-center gap-1.5 rounded-md bg-primary-soft px-2 py-0.5 text-[11px] font-semibold text-primary">
                        <span className="size-1.5 rounded-full bg-tier-safe" />
                        Aktif
                    </span>
                </div>

                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <button
                        type="button"
                        disabled={processingRole !== null}
                        onClick={() => handleSwitch('pharmacist')}
                        data-test="demo-login-pharmacist"
                        className="flex items-start gap-2.5 rounded-lg border border-border bg-background px-3 py-2.5 text-left transition-colors hover:border-primary hover:bg-primary-soft/60 disabled:opacity-60"
                    >
                        <div className="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-primary text-primary-foreground">
                            {processingRole === 'pharmacist' ? (
                                <Spinner className="size-3.5" />
                            ) : (
                                <ShieldCheck className="size-4" />
                            )}
                        </div>
                        <div className="min-w-0">
                            <div className="text-xs font-semibold text-foreground">
                                Masuk sebagai Apoteker
                            </div>
                            <div className="truncate text-[11px] text-muted-foreground">
                                Akses penuh · Master &amp; Audit
                            </div>
                        </div>
                    </button>

                    <button
                        type="button"
                        disabled={processingRole !== null}
                        onClick={() => handleSwitch('warehouse_staff')}
                        data-test="demo-login-staff"
                        className="flex items-start gap-2.5 rounded-lg border border-border bg-background px-3 py-2.5 text-left transition-colors hover:border-primary hover:bg-primary-soft/60 disabled:opacity-60"
                    >
                        <div className="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-secondary text-foreground">
                            {processingRole === 'warehouse_staff' ? (
                                <Spinner className="size-3.5" />
                            ) : (
                                <Warehouse className="size-4" />
                            )}
                        </div>
                        <div className="min-w-0">
                            <div className="text-xs font-semibold text-foreground">
                                Masuk sebagai Staf Gudang
                            </div>
                            <div className="truncate text-[11px] text-muted-foreground">
                                Penerimaan, FEFO, &amp; Radar
                            </div>
                        </div>
                    </button>
                </div>
            </div>
        );
    }

    return (
        <div className="rounded-lg border border-sidebar-border bg-background/80 p-2.5 group-data-[collapsible=icon]:hidden">
            <div className="mb-2 flex items-center justify-between text-[11px] font-semibold text-muted-foreground">
                <span>Mode Demo Portofolio</span>
                <span
                    className="size-2 rounded-full bg-tier-safe"
                    title="Demo Mode Aktif"
                />
            </div>

            <div
                className="grid grid-cols-2 gap-1.5"
                role="group"
                aria-label="Ganti Peran Demo"
            >
                <button
                    type="button"
                    disabled={processingRole !== null}
                    onClick={() => handleSwitch('pharmacist')}
                    data-test="switch-role-pharmacist"
                    className={cn(
                        'inline-flex items-center justify-center gap-1 rounded-md border px-2 py-1.5 text-xs font-semibold transition-colors',
                        activeRole === 'pharmacist'
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'border-border bg-card text-muted-foreground hover:border-border-strong hover:text-foreground',
                    )}
                >
                    {processingRole === 'pharmacist' && (
                        <Spinner className="size-3" />
                    )}
                    Apoteker
                </button>

                <button
                    type="button"
                    disabled={processingRole !== null}
                    onClick={() => handleSwitch('warehouse_staff')}
                    data-test="switch-role-staff"
                    className={cn(
                        'inline-flex items-center justify-center gap-1 rounded-md border px-2 py-1.5 text-xs font-semibold transition-colors',
                        activeRole === 'warehouse_staff'
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'border-border bg-card text-muted-foreground hover:border-border-strong hover:text-foreground',
                    )}
                >
                    {processingRole === 'warehouse_staff' && (
                        <Spinner className="size-3" />
                    )}
                    Staf Gudang
                </button>
            </div>
        </div>
    );
}
