<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PermissionList from '@/components/admin/PermissionList.vue';
import RoleEditor from '@/components/admin/RoleEditor.vue';
import type { ManagedRole, RoleSettings } from '@/components/admin/roles';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import type { Paginated } from '@/lib/api';
import { users as usersPage } from '@/routes/admin';
import { index as facilitiesApi } from '@/routes/api/admin/facilities';
import {
    destroy as deleteRole,
    index as rolesApi,
} from '@/routes/api/admin/roles';
import type { Facility } from '@/types';

const { canPermission } = useCurrentUser();
const canManageUsers = canPermission('users.manage');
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
const builtIn = computed(
    () => data.value?.data.roles.filter((role) => role.is_system) ?? [],
);
const custom = computed(
    () => data.value?.data.roles.filter((role) => !role.is_system) ?? [],
);

const editorOpen = ref(false);
const editorRole = ref<ManagedRole | null>(null);
const copying = ref(false);
const deleting = ref<string | null>(null);

function open(role: ManagedRole | null, copy = false): void {
    editorRole.value = role;
    copying.value = copy;
    editorOpen.value = true;
}

async function remove(role: ManagedRole): Promise<void> {
    if (
        !window.confirm(`Delete the ${role.label} role? This cannot be undone.`)
    ) {
        return;
    }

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

const steps = [
    {
        icon: 'shield' as const,
        title: 'A role is a set of permissions',
        text: 'Create roles that match real jobs, such as Nurse or Clinician, and turn on what each one needs.',
    },
    {
        icon: 'users' as const,
        title: 'Everyone has one role',
        text: 'Give someone a role when you add them on the Users page. Change it there at any time.',
    },
    {
        icon: 'stethoscope' as const,
        title: 'Sign-off needs a verified clinician',
        text: 'Completing visits and approving content also need the person to be marked as a verified clinician.',
    },
];
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Roles and permissions"
            help="Roles decide which pages and actions people can use. Built-in roles cannot be deleted. The super administrator role is fixed and is not listed."
        >
            <AppButton icon="plus" @click="open(null)">Create role</AppButton>
        </PageHeader>

        <ol class="grid gap-3 md:grid-cols-3">
            <li
                v-for="(step, index) in steps"
                :key="step.title"
                class="flex gap-3 rounded-xl border border-line bg-canvas p-4"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand-800"
                    ><AppIcon :name="step.icon" class="size-4.5"
                /></span>
                <div class="flex flex-col gap-1">
                    <p class="text-sm font-semibold">
                        {{ index + 1 }}. {{ step.title }}
                    </p>
                    <p class="text-sm leading-relaxed text-soft">
                        {{ step.text }}
                    </p>
                </div>
            </li>
        </ol>

        <ErrorState v-if="error && !data" :error="error" @retry="reload" />
        <SkeletonRows v-else-if="loading && !data" :rows="5" />

        <template v-else>
            <section
                v-for="list in [
                    {
                        title: 'Your roles',
                        roles: custom,
                        empty: 'No custom roles yet. Create one for each kind of job, for example Nurse or Clinician.',
                    },
                    { title: 'Built-in roles', roles: builtIn, empty: '' },
                ]"
                :key="list.title"
                class="flex flex-col gap-3"
            >
                <h2 class="text-lg font-semibold">{{ list.title }}</h2>
                <div
                    v-if="list.roles.length === 0 && list.empty"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-dashed border-line-strong p-5 text-sm text-soft"
                >
                    {{ list.empty }}
                    <AppButton
                        variant="secondary"
                        icon="plus"
                        @click="open(null)"
                        >Create role</AppButton
                    >
                </div>
                <div class="grid gap-4 lg:grid-cols-2">
                    <article
                        v-for="role in list.roles"
                        :key="role.value"
                        class="flex flex-col gap-4 panel p-5"
                    >
                        <div class="flex flex-col gap-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold">
                                    {{ role.label }}
                                </h3>
                                <AppBadge
                                    :tone="
                                        role.facility_name ? 'brand' : 'neutral'
                                    "
                                    >{{
                                        role.facility_name
                                            ? `Only ${role.facility_name}`
                                            : 'Every facility'
                                    }}</AppBadge
                                >
                            </div>
                            <p
                                v-if="role.description"
                                class="text-sm leading-relaxed text-soft"
                            >
                                {{ role.description }}
                            </p>
                        </div>
                        <PermissionList :permissions="role.permissions" />
                        <div
                            class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3"
                        >
                            <Link
                                v-if="canManageUsers"
                                :href="
                                    usersPage.url({
                                        query: { role: role.value },
                                    })
                                "
                                class="text-sm font-medium text-brand-700 underline decoration-brand-200 underline-offset-4"
                                >{{ role.users_count }}
                                {{
                                    role.users_count === 1 ? 'person' : 'people'
                                }}</Link
                            >
                            <span v-else class="text-sm text-soft"
                                >{{ role.users_count }}
                                {{
                                    role.users_count === 1 ? 'person' : 'people'
                                }}</span
                            >
                            <div class="flex flex-wrap gap-1">
                                <AppButton
                                    variant="ghost"
                                    size="sm"
                                    @click="open(role)"
                                    >{{
                                        role.editable ? 'Edit' : 'View'
                                    }}</AppButton
                                >
                                <AppButton
                                    v-if="role.value !== 'patient'"
                                    variant="ghost"
                                    size="sm"
                                    icon="copy"
                                    @click="open(role, true)"
                                    >Copy</AppButton
                                >
                                <AppButton
                                    v-if="role.deletable"
                                    variant="ghost"
                                    size="sm"
                                    icon="trash"
                                    :loading="deleting === role.value"
                                    @click="remove(role)"
                                    >Delete</AppButton
                                >
                            </div>
                        </div>
                    </article>
                </div>
            </section>
        </template>

        <RoleEditor
            :open="editorOpen"
            :role="editorRole"
            :copy="copying"
            :permissions="data?.data.permissions ?? []"
            :templates="data?.data.templates ?? []"
            :facilities="activeFacilities"
            @close="editorOpen = false"
            @saved="reload"
        />
    </div>
</template>
