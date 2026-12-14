<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import FormField from '@/components/base/FormField.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import ToggleSwitch from '@/components/base/ToggleSwitch.vue';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import { index as facilitiesApi } from '@/routes/api/admin/facilities';
import {
    destroy as deleteRole,
    index as rolesApi,
    store as createRole,
    update as updateRole,
} from '@/routes/api/admin/roles';
import type { Facility } from '@/types';
import type { Paginated } from '@/lib/api';

type RolePermission = {
    value: string;
    label: string;
    group: string;
    facility_assignable: boolean;
};
type ManagedRole = {
    value: string;
    label: string;
    facility_id: number | null;
    facility_name: string | null;
    is_system: boolean;
    editable: boolean;
    users_count: number;
    permissions: string[];
};
type RoleSettings = {
    data: { roles: ManagedRole[]; permissions: RolePermission[] };
};

const { user, isAdmin } = useCurrentUser();
const { data, loading, error, reload } = useResource<RoleSettings>(() =>
    rolesApi(),
);
const facilities = useResource<Paginated<Facility>>(() =>
    facilitiesApi({ query: { per_page: 200 } }),
);
const activeFacilities = computed(
    () =>
        facilities.data.value?.data.filter((facility) => facility.active) ?? [],
);

const editorOpen = ref(false);
const editingRole = ref<ManagedRole | null>(null);
const saving = ref(false);
const deleting = ref<string | null>(null);
const fields = reactive({ name: '', facility_id: null as number | null });
const selected = ref<string[]>([]);

watch(editorOpen, (open) => {
    if (open && !isAdmin.value) {
        fields.facility_id = user.value?.facility_id ?? null;
    }
});

const groups = computed(() => {
    const permissions = data.value?.data.permissions ?? [];
    const labels = [
        ...new Set(permissions.map((permission) => permission.group)),
    ];

    return labels.map((label) => ({
        label,
        permissions: permissions.filter(
            (permission) => permission.group === label,
        ),
    }));
});

function create(): void {
    editingRole.value = null;
    fields.name = '';
    fields.facility_id = user.value?.facility_id ?? null;
    selected.value = [];
    editorOpen.value = true;
}

function edit(role: ManagedRole): void {
    editingRole.value = role;
    fields.name = role.label;
    fields.facility_id = role.facility_id;
    selected.value = [...role.permissions];
    editorOpen.value = true;
}

function toggle(permission: string, enabled: boolean): void {
    const selectedPermissions = new Set(selected.value);
    if (enabled) {
        selectedPermissions.add(permission);
    } else {
        selectedPermissions.delete(permission);
    }
    selected.value = [...selectedPermissions];
}

async function save(): Promise<void> {
    saving.value = true;
    const payload = {
        name: fields.name,
        facility_id: isAdmin.value
            ? fields.facility_id
            : user.value?.facility_id,
        permissions: selected.value,
    };

    try {
        if (editingRole.value) {
            await api(updateRole(editingRole.value.value), payload);
        } else {
            await api(createRole(), payload);
        }
        toast.success(editingRole.value ? 'Role updated.' : 'Role created.');
        editorOpen.value = false;
        await reload();
    } catch (failure) {
        toast.error((failure as ApiError).message);
    } finally {
        saving.value = false;
    }
}

async function remove(role: ManagedRole): Promise<void> {
    deleting.value = role.value;

    try {
        await api(deleteRole(role.value));
        toast.success(`${role.label} deleted.`);
        await reload();
    } catch (failure) {
        toast.error((failure as ApiError).message);
    } finally {
        deleting.value = null;
    }
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Roles and permissions"
            help="Create roles and choose which features they can use. Facility administrators can create roles only for their own facility. Super administrator access is fixed."
        >
            <AppButton icon="plus" @click="create">Create role</AppButton>
        </PageHeader>

        <ErrorState v-if="error && !data" :error="error" @retry="reload" />
        <SkeletonRows v-else-if="loading && !data" :rows="5" />
        <EmptyState
            v-else-if="(data?.data.roles.length ?? 0) === 0"
            icon="shield"
            title="No roles available"
        />

        <div v-else class="flex flex-col gap-4">
            <section
                v-for="role in data?.data.roles ?? []"
                :key="role.value"
                class="flex flex-wrap items-center justify-between gap-4 panel p-5"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-semibold">{{ role.label }}</h2>
                        <AppBadge v-if="role.is_system" tone="neutral"
                            >Built-in</AppBadge
                        >
                        <AppBadge v-if="role.facility_name" tone="brand">{{
                            role.facility_name
                        }}</AppBadge>
                        <AppBadge v-else-if="!role.is_system" tone="neutral"
                            >All facilities</AppBadge
                        >
                    </div>
                    <p class="mt-1 text-sm text-soft">
                        {{ role.permissions.length }} permissions ·
                        {{ role.users_count }} assigned users
                    </p>
                </div>
                <div class="flex gap-2">
                    <AppButton
                        v-if="role.editable"
                        variant="secondary"
                        @click="edit(role)"
                        >Edit</AppButton
                    >
                    <AppButton
                        v-if="!role.is_system && role.users_count === 0"
                        variant="danger"
                        :loading="deleting === role.value"
                        @click="remove(role)"
                        >Delete</AppButton
                    >
                </div>
            </section>

            <section
                class="rounded-xl border border-line bg-canvas p-4 text-sm text-soft"
            >
                The Super administrator role is fixed and cannot access patient
                records or portal accounts. Facility roles are locked to their
                assigned facility, including user management, reports and audit
                logs. Clinical sign-off still requires an individual user’s
                sign-off permission.
            </section>
        </div>

        <AppModal
            :open="editorOpen"
            :title="editingRole ? `Edit ${editingRole.label}` : 'Create role'"
            size="lg"
            @close="editorOpen = false"
        >
            <form
                id="role-form"
                class="flex flex-col gap-5"
                @submit.prevent="save"
            >
                <FormField label="Role name" for="role-name">
                    <input
                        id="role-name"
                        v-model="fields.name"
                        v-focus
                        required
                        minlength="2"
                        maxlength="80"
                        class="field-input"
                    />
                </FormField>
                <FormField
                    v-if="isAdmin && !editingRole"
                    label="Facility scope"
                    for="role-facility"
                    help="Leave blank to create a role that can be assigned across facilities."
                >
                    <select
                        id="role-facility"
                        v-model="fields.facility_id"
                        class="field-input"
                    >
                        <option :value="null">All facilities</option>
                        <option
                            v-for="facility in activeFacilities"
                            :key="facility.id"
                            :value="facility.id"
                        >
                            {{ facility.name }}
                        </option>
                    </select>
                </FormField>
                <fieldset class="flex flex-col gap-5">
                    <legend class="mb-4 text-sm font-semibold">
                        Permissions
                    </legend>
                    <section
                        v-for="group in groups"
                        :key="group.label"
                        class="grid gap-3 sm:grid-cols-2"
                    >
                        <h3
                            class="text-sm font-semibold text-soft sm:col-span-2"
                        >
                            {{ group.label }}
                        </h3>
                        <ToggleSwitch
                            v-for="permission in group.permissions"
                            :key="permission.value"
                            :model-value="selected.includes(permission.value)"
                            :label="permission.label"
                            @update:model-value="
                                toggle(permission.value, $event)
                            "
                        />
                    </section>
                </fieldset>
            </form>
            <template #footer>
                <AppButton variant="secondary" @click="editorOpen = false"
                    >Cancel</AppButton
                >
                <AppButton type="submit" form="role-form" :loading="saving">
                    {{ editingRole ? 'Save role' : 'Create role' }}
                </AppButton>
            </template>
        </AppModal>
    </div>
</template>
