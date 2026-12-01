export type UserRole = 'pharmacist' | 'warehouse_staff';

export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    role_label: string;
    role_short_label: string;
    is_pharmacist: boolean;
    is_active: boolean;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type SidebarCounts = {
    expiredCount: number;
    criticalCount: number;
    returnDeadlineCount: number;
};
