<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import AvatarMark from '@/components/base/AvatarMark.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import FormField from '@/components/base/FormField.vue';
import ListHeader from '@/components/base/ListHeader.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import TemporaryPassword from '@/components/base/TemporaryPassword.vue';
import ToggleSwitch from '@/components/base/ToggleSwitch.vue';
import { useApiForm } from '@/composables/useApiForm';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useList } from '@/composables/useList';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { useOptions } from '@/composables/useOptions';
import { api, ApiError } from '@/lib/api';
import type { Paginated, Wrapped } from '@/lib/api';
import { index as facilitiesApi } from '@/routes/api/admin/facilities';
import {
    destroy as destroyUser,
    index as usersApi,
    store as storeUser,
    update as updateUser,
} from '@/routes/api/admin/users';
import type { Facility, Role, RoleOption, User } from '@/types';

const { user: current, isAdmin } = useCurrentUser();
const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    User,
    { search: string; role: string }
>(usersApi(), { search: '', role: '' });
const facilities = useResource<Paginated<Facility>>(() =>
    facilitiesApi({ query: { per_page: 200 } }),
);
const activeFacilities = computed(
    () =>
        facilities.data.value?.data.filter((facility) => facility.active) ?? [],
);

const open = ref(false);
const editing = ref<User | null>(null);
const credentials = ref<{ email: string; password: string } | null>(null);

const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    name: '',
    email: '',
    role: 'healthcare_staff' as Role,
    facility_id: null as number | null,
    can_sign_off: false,
    active: true,
}));

const allRoles = useOptions<Role>('roles');

/** Patients get their account from the patient record. */
const roles = computed(
    () =>
        allRoles.value.filter(
            (option) => option.value !== 'patient',
        ) as RoleOption[],
);

watch(
    () => fields.role,
    (role) => {
        const definition = roles.value.find((option) => option.value === role);
        if (role === 'administrator') {
            fields.facility_id = null;
        } else if (definition?.facility_id) {
            fields.facility_id = definition.facility_id;
        }
    },
);

function edit(user: User | null): void {
    editing.value = user;
    credentials.value = null;
    reset(
        user && user.role !== 'patient'
            ? {
                  name: user.name,
                  email: user.email,
                  role: user.role,
                  facility_id: user.facility_id,
                  can_sign_off: user.can_sign_off,
                  active: user.active,
              }
            : {
                  facility_id: !isAdmin.value
                      ? (current.value?.facility_id ?? null)
                      : null,
              },
    );
    open.value = true;
}

async function save(): Promise<void> {
    const result = await submit<
        Wrapped<User> & { temporary_password?: string }
    >(editing.value ? updateUser(editing.value.id) : storeUser());

    if (!result) {
        return;
    }

    void reload();

    if (result.temporary_password) {
        credentials.value = {
            email: result.data.email,
            password: result.temporary_password,
        };
    } else {
        open.value = false;
        toast.success('User saved.');
    }
}

async function deactivate(user: User): Promise<void> {
    try {
        await api(destroyUser(user.id));
        void reload();
        toast.success(`${user.name} can no longer sign in.`);
    } catch (failure) {
        const apiError = failure as ApiError;
        toast.error(Object.values(apiError.fields)[0] ?? apiError.message);
    }
}

const columns = ['Name', 'Role', 'Facility', 'Permissions', ''];
const template =
    '@3xl:grid-cols-[minmax(0,1.2fr)_9rem_minmax(0,1fr)_9rem_6.5rem]';
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Users"
            help="Accounts are deactivated rather than deleted so clinical records keep their author. Patient accounts are created from the patient's record by clinic staff."
        >
            <AppButton icon="plus" @click="edit(null)">Add user</AppButton>
        </PageHeader>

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
                    <option value="">All roles</option>
                    <option
                        v-for="option in allRoles"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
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
                        ]"
                    >
                        <div
                            class="flex min-w-0 basis-full items-center gap-3.5"
                        >
                            <AvatarMark :name="user.name" />
                            <div class="min-w-0">
                                <p class="truncate text-[15px] font-medium">
                                    {{ user.name }}
                                </p>
                                <p class="truncate text-soft">
                                    {{ user.email }}
                                </p>
                            </div>
                        </div>
                        <span class="text-soft">{{ user.role_label }}</span>
                        <span class="min-w-0 truncate text-soft">{{
                            user.facility?.name ?? ''
                        }}</span>
                        <div class="flex flex-wrap gap-1.5">
                            <AppBadge v-if="user.can_sign_off" tone="brand"
                                >Sign-off</AppBadge
                            >
                            <AppBadge v-if="!user.active">Inactive</AppBadge>
                        </div>
                        <div class="ml-auto flex">
                            <AppButton
                                v-if="user.role !== 'patient'"
                                variant="ghost"
                                size="sm"
                                @click="edit(user)"
                                >Edit</AppButton
                            >
                            <AppButton
                                v-else-if="user.active"
                                variant="ghost"
                                size="sm"
                                @click="deactivate(user)"
                                >Deactivate</AppButton
                            >
                        </div>
                    </li>
                </ul>
            </template>
            <PaginationBar v-model="page" :meta="meta" />
        </section>

        <AppModal
            :open="open"
            :title="
                credentials ? 'User added' : editing ? 'Edit user' : 'Add user'
            "
            size="sm"
            @close="open = false"
        >
            <TemporaryPassword
                v-if="credentials"
                :email="credentials.email"
                :password="credentials.password"
            />
            <form
                v-else
                id="user-form"
                class="flex flex-col gap-4"
                @submit.prevent="save"
            >
                <FormField label="Name" for="user-name" :error="errors.name">
                    <input
                        id="user-name"
                        v-model="fields.name"
                        v-focus
                        maxlength="120"
                        required
                        class="field-input"
                    />
                </FormField>
                <FormField label="Email" for="user-email" :error="errors.email">
                    <input
                        id="user-email"
                        v-model="fields.email"
                        type="email"
                        required
                        autocomplete="off"
                        class="field-input"
                    />
                </FormField>
                <FormField
                    label="Role"
                    help="Available roles depend on your permissions and facility. Your administrator controls what each role can access."
                    :error="errors.role"
                >
                    <SegmentedControl
                        v-model="fields.role"
                        label="Role"
                        :options="roles"
                        :disabled="editing?.id === current?.id"
                    />
                </FormField>
                <FormField
                    v-if="fields.role !== 'administrator'"
                    :label="
                        roles.find((option) => option.value === fields.role)
                            ?.facility_id
                            ? 'Managed facility'
                            : 'Facility'
                    "
                    for="user-facility"
                    help="Staff and facility administrators are assigned to one facility."
                    :error="errors.facility_id"
                >
                    <select
                        id="user-facility"
                        v-model="fields.facility_id"
                        required
                        class="field-input"
                    >
                        <option :value="null" disabled>Choose one</option>
                        <option
                            v-for="facility in activeFacilities"
                            :key="facility.id"
                            :value="facility.id"
                        >
                            {{ facility.name }}
                        </option>
                    </select>
                </FormField>
                <ToggleSwitch
                    v-model="fields.can_sign_off"
                    label="Clinical sign-off"
                    help="Allows completing and releasing consultations, and reviewing rules and knowledge. Grant it only to qualified clinicians."
                />
                <ToggleSwitch
                    v-if="editing && editing.id !== current?.id"
                    v-model="fields.active"
                    label="Can sign in"
                />
            </form>
            <template #footer>
                <AppButton v-if="credentials" @click="open = false"
                    >Done</AppButton
                >
                <template v-else>
                    <AppButton variant="secondary" @click="open = false"
                        >Cancel</AppButton
                    >
                    <AppButton
                        type="submit"
                        form="user-form"
                        :loading="processing"
                        >{{ editing ? 'Save user' : 'Add user' }}</AppButton
                    >
                </template>
            </template>
        </AppModal>
    </div>
</template>
