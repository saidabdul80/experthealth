export type Role = string;

export type RoleOption = {
    value: Role;
    label: string;
    description?: string | null;
    facility_id?: number | null;
    facility_name?: string | null;
    is_system?: boolean;
    permissions?: string[];
};

export type User = {
    id: number;
    name: string;
    email: string;
    role: Role;
    role_label: string;
    permissions?: string[];
    facility_id: number | null;
    facility?: { id: number; name: string; lga: string } | null;
    can_sign_off: boolean;
    active: boolean;
    password_change_required: boolean;
    created_at: string;
};

export type Auth = {
    user: User | null;
};
