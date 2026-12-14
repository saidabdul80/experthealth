<script setup lang="ts">
import { computed, reactive, watch } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import ToggleSwitch from '@/components/base/ToggleSwitch.vue';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import {
    index as rolesApi,
    update as updateRole,
} from '@/routes/api/admin/roles';

type RolePermission = { value: string; label: string; group: string };
type ManagedRole = { value: string; label: string; permissions: string[] };
type RoleSettings = {
    data: { roles: ManagedRole[]; permissions: RolePermission[] };
};

const { data, loading, error, reload } = useResource<RoleSettings>(() =>
    rolesApi(),
);
const selected = reactive<Record<string, string[]>>({});
const saved = reactive<Record<string, string[]>>({});
const saving = reactive<Record<string, boolean>>({});

watch(
    () => data.value,
    (settings) => {
        for (const role of settings?.data.roles ?? []) {
            selected[role.value] = [...role.permissions];
            saved[role.value] = [...role.permissions];
        }
    },
    { immediate: true },
);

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

function isEnabled(role: string, permission: string): boolean {
    return selected[role]?.includes(permission) ?? false;
}

function setEnabled(role: string, permission: string, enabled: boolean): void {
    const permissions = new Set(selected[role] ?? []);
    if (enabled) {
        permissions.add(permission);
    } else {
        permissions.delete(permission);
    }
    selected[role] = [...permissions];
}

function hasChanges(role: string): boolean {
    const current = [...(selected[role] ?? [])].sort();
    const original = [...(saved[role] ?? [])].sort();

    return JSON.stringify(current) !== JSON.stringify(original);
}

async function save(role: ManagedRole): Promise<void> {
    saving[role.value] = true;

    try {
        await api(updateRole(role.value), {
            permissions: selected[role.value] ?? [],
        });
        saved[role.value] = [...(selected[role.value] ?? [])];
        toast.success(`${role.label} permissions saved.`);
        await reload();
    } catch (failure) {
        const apiError = failure as ApiError;
        toast.error(apiError.message);
    } finally {
        saving[role.value] = false;
    }
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Roles and permissions"
            help="Choose which features each role can use. Super administrator access is fixed and cannot be edited here. Changes apply to every user with that role."
        />

        <ErrorState v-if="error && !data" :error="error" @retry="reload" />
        <SkeletonRows v-else-if="loading && !data" :rows="5" />

        <div v-else class="flex flex-col gap-5">
            <section
                v-for="role in data?.data.roles ?? []"
                :key="role.value"
                class="overflow-hidden panel"
            >
                <header
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4"
                >
                    <div>
                        <h2 class="text-lg font-semibold">{{ role.label }}</h2>
                        <p class="mt-1 text-sm text-soft">
                            Applies to all users assigned this role.
                        </p>
                    </div>
                    <AppButton
                        :disabled="!hasChanges(role.value)"
                        :loading="saving[role.value]"
                        @click="save(role)"
                        >Save permissions</AppButton
                    >
                </header>

                <div class="grid gap-5 p-5 lg:grid-cols-2">
                    <section
                        v-for="group in groups"
                        :key="group.label"
                        class="flex flex-col gap-3"
                    >
                        <h3 class="text-sm font-semibold text-soft">
                            {{ group.label }}
                        </h3>
                        <ToggleSwitch
                            v-for="permission in group.permissions"
                            :key="permission.value"
                            :model-value="
                                isEnabled(role.value, permission.value)
                            "
                            :label="permission.label"
                            @update:model-value="
                                setEnabled(role.value, permission.value, $event)
                            "
                        />
                    </section>
                </div>
            </section>

            <section
                class="rounded-xl border border-line bg-canvas p-4 text-sm text-soft"
            >
                Super administrator access is fixed. Super administrators retain
                system-wide management access and cannot access patient records
                or portal accounts. Facility-scoped permissions still apply only
                to the user’s assigned facility, and clinical sign-off still
                requires the user’s individual sign-off permission.
            </section>
        </div>
    </div>
</template>
