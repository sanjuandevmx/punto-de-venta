export type Role = {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
    permissions?: string[];
};

export type User = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    avatar?: string;
    email_verified_at: string | null;
    role_id?: number | null;
    role?: Role | null;
    active?: boolean;
    permissions?: string[];
    last_login_at?: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type ManagedUser = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    active: boolean;
    last_login_at: string | null;
    role: Pick<Role, 'id' | 'name' | 'slug'> | null;
    created_at: string;
};

export type PermissionModule = {
    label: string;
    abilities: Record<string, string>;
};

export type AuditLogEntry = {
    id: number;
    action: string;
    module: string;
    user: Pick<User, 'id' | 'name' | 'email'> | null;
    subject_type: string | null;
    subject_id: number | null;
    properties: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
