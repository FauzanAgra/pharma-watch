import type { Auth, SidebarCounts } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            demoMode: boolean;
            sidebarCounts: SidebarCounts;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
