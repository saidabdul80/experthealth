<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import UserEditor from '@/components/admin/UserEditor.vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AvatarMark from '@/components/base/AvatarMark.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import ListHeader from '@/components/base/ListHeader.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useList } from '@/composables/useList';
import { useOptions } from '@/composables/useOptions';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import type { Paginated } from '@/lib/api';
import { roles as rolesPage } from '@/routes/admin';
import { index as facilitiesApi } from '@/routes/api/admin/facilities';
import {
    destroy as destroyUser,
    index as usersApi,
} from '@/routes/api/admin/users';
import type { Facility, User } from '@/types';

const { user: current, isAdmin, canPermission } = useCurrentUser();
const canManageRoles = canPermission('roles.manage');
const roles = useOptions('roles');

const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    User,
    { search: string; role: string; status: string; facility_id: string }
>(usersApi(), {
    search: '',
    role: new URLSearchParams(window.location.search).get('role') ?? '',
    status: 'active',
    facility_id: '',
});
const facilities = useResource<Paginated<Facility>>(() =>
    facilitiesApi({ query: { per_page: 200 } }),
);
const activeFacilities = computed(
    () =>
        facilities.data.value?.data.filter((facility) => facility.active) ?? [],
);

const editorOpen = ref(false);
const editing = ref<User | null>(null);

function edit(user: User | null): void {
    editing.value = user;
    editorOpen.value = true;
}

async function deactivatePatient(user: User): Promise<void> {
    if (
        !window.confirm(`Stop ${user.name} signing in to the patient portal?`)
    ) {
        return;
    }

    try {
        await api(destroyUser(user.id));
        void reload();
        toast.success(`${user.name} can no longer sign in.`);
    } catch (failure) {
        const apiError = failure as ApiError;
        toast.error(Object.values(apiError.fields)[0] ?? apiError.message);
    }
}

const columns = ['Person', 'Role', 'Facility', 'Status', ''];
const template =
    '@3xl:grid-cols-[minmax(0,1.3fr)_minmax(0,0.9fr)_minmax(0,1fr)_minmax(0,1fr)_5.5rem]';
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Users"
            help="Everyone who can sign in. Accounts are turned off rather than deleted, so records keep their author. Patients get their account from their patient record."
        >
            <AppButton icon="plus" @click="edit(null)">Add user</AppButton>
        </PageHeader>

        <p
            class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-xl border border-line bg-canvas px-4 py-3 text-sm text-soft"
        >
            <span
                >What someone can do depends on their role. Clinicians who
                complete visits must also be marked as verified
                clinicians.</span
            >
            <Link
                v-if="canManageRoles"
                :href="rolesPage.url()"
                class="font-medium text-brand-700 underline decoration-brand-200 underline-offset-4"
                >See what each role can do</Link
            >
        </p>

        <section class="@container overflow-hidden panel">
            <div
                class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3.5"
            >
                <SearchInput
                    v-model="filters.search"
                    placeholder="Search name or email"
                />
                <select
                    v-model="filters.role"
                    class="field-input w-auto"
                    aria-label="Role"
                >
                    <option value="">Every role</option>
                    <option
                        v-for="option in roles"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                    <option value="patient">Patient</option>
                </select>
                <select
                    v-if="isAdmin"
                    v-model="filters.facility_id"
                    class="field-input w-auto"
                    aria-label="Facility"
                >
                    <option value="">Every facility</option>
                    <option
                        v-for="facility in activeFacilities"
                        :key="facility.id"
                        :value="String(facility.id)"
                    >
                        {{ facility.name }}
                    </option>
                </select>
                <select
                    v-model="filters.status"
                    class="field-input w-auto"
                    aria-label="Status"
                >
                    <option value="active">Active</option>
                    <option value="inactive">Turned off</option>
                    <option value="">Active and turned off</option>
                </select>
            </div>
            <ErrorState
                v-if="error && !loaded"
                :error="error"
                @retry="reload"
            />
            <SkeletonRows v-else-if="!loaded" :rows="6" />
            <EmptyState
                v-else-if="items.length === 0"
                icon="users"
                title="No users match"
                text="Try another role, facility or status."
            />
            <template v-else>
                <ListHeader :columns="columns" :class="template" />
                <ul
                    :class="[
                        'divide-y divide-line transition-opacity',
                        loading && 'opacity-60',
                    ]"
                >
                    <li
                        v-for="user in items"
                        :key="user.id"
                        :class="[
                            'flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3 text-sm @3xl:grid',
                            template,
                            !user.active && 'bg-canvas/60',
                        ]"
                    >
                        <div
                            class="flex min-w-0 basis-full items-center gap-3.5"
                        >
                            <AvatarMark :name="user.name" />
                            <div class="min-w-0">
                                <p class="truncate text-[15px] font-medium">
                                    {{ user.name }}
                                    <span
                                        v-if="user.id === current?.id"
                                        class="font-normal text-faint"
                                        >(you)</span
                                    >
                                </p>
                                <p class="truncate text-soft">
                                    {{ user.email }}
                                </p>
                            </div>
                        </div>
                        <span class="min-w-0 truncate">{{
                            user.role_label
                        }}</span>
                        <span class="min-w-0 truncate text-soft">{{
                            user.facility?.name ??
                            (user.role === 'administrator'
                                ? 'All facilities'
                                : '')
                        }}</span>
                        <div class="flex flex-wrap gap-1.5">
                            <AppBadge v-if="!user.active" tone="red"
                                >Turned off</AppBadge
                            >
                            <AppBadge v-if="user.can_sign_off" tone="brand"
                                >Verified clinician</AppBadge
                            >
                            <AppBadge
                                v-if="
                                    user.active && user.password_change_required
                                "
                                tone="amber"
                                >Temporary password</AppBadge
                            >
                        </div>
                        <div class="ml-auto flex">
                            <AppButton
                                v-if="user.role !== 'patient'"
                                variant="ghost"
                                size="sm"
                                @click="edit(user)"
                                >Manage</AppButton
                            >
                            <AppButton
                                v-else-if="user.active"
                                variant="ghost"
                                size="sm"
                                @click="deactivatePatient(user)"
                                >Turn off</AppButton
                            >
                        </div>
                    </li>
                </ul>
            </template>
            <PaginationBar v-model="page" :meta="meta" />
        </section>

        <UserEditor
            :open="editorOpen"
            :user="editing"
            :facilities="activeFacilities"
            @close="editorOpen = false"
            @saved="reload"
        />
    </div>
</template>
