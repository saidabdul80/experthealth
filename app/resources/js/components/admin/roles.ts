export type RolePermission = {
    value: string;
    label: string;
    description: string;
    group: string;
    requires: string[];
    needs_verified_clinician: boolean;
};

export type ManagedRole = {
    value: string;
    label: string;
    description: string | null;
    facility_id: number | null;
    facility_name: string | null;
    is_system: boolean;
    editable: boolean;
    deletable: boolean;
    users_count: number;
    permissions: string[];
};

export type RoleTemplate = {
    name: string;
    description: string;
    permissions: string[];
};

export type RoleSettings = {
    data: {
        roles: ManagedRole[];
        permissions: RolePermission[];
        templates: RoleTemplate[];
    };
};

/** Adds what each chosen permission needs, and drops what lost its basis. */
export function resolvePermissions(
    all: RolePermission[],
    chosen: string[],
    changed: string,
    enabled: boolean,
): string[] {
    const next = new Set(chosen);

    if (enabled) {
        next.add(changed);
        all.find(
            (permission) => permission.value === changed,
        )?.requires.forEach((required) => next.add(required));
    } else {
        next.delete(changed);
        all.filter((permission) =>
            permission.requires.includes(changed),
        ).forEach((dependent) => next.delete(dependent.value));
    }

    return all
        .map((permission) => permission.value)
        .filter((value) => next.has(value));
}
