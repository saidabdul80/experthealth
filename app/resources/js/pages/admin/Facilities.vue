<script setup lang="ts">
import { ref } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import FormField from '@/components/base/FormField.vue';
import ListHeader from '@/components/base/ListHeader.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import ToggleSwitch from '@/components/base/ToggleSwitch.vue';
import { useApiForm } from '@/composables/useApiForm';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useList } from '@/composables/useList';
import { toast } from '@/composables/useToast';
import {
    index as facilitiesApi,
    store as storeFacility,
    update as updateFacility,
} from '@/routes/api/admin/facilities';
import type { Facility } from '@/types';

const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    Facility,
    { search: string }
>(facilitiesApi(), { search: '' });
const { isAdmin } = useCurrentUser();

const open = ref(false);
const editing = ref<Facility | null>(null);
const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    name: '',
    lga: '',
    address: '' as string | null,
    active: true,
}));

function edit(facility: Facility | null): void {
    editing.value = facility;
    reset(
        facility
            ? {
                  name: facility.name,
                  lga: facility.lga,
                  address: facility.address,
                  active: facility.active,
              }
            : {},
    );
    open.value = true;
}

async function save(): Promise<void> {
    const saved = await submit(
        editing.value ? updateFacility(editing.value.id) : storeFacility(),
    );

    if (saved) {
        open.value = false;
        void reload();
        toast.success('Facility saved.');
    }
}

const columns = ['Facility', 'LGA', 'Staff', 'Patients', 'Status', ''];
const template =
    '@3xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_4rem_5rem_6rem_4rem]';
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            :title="isAdmin ? 'Facilities' : 'Facility details'"
            help="Staff and patients belong to one facility. Deactivating a facility keeps its records."
        >
            <AppButton v-if="isAdmin" icon="plus" @click="edit(null)"
                >Add facility</AppButton
            >
        </PageHeader>

        <section class="@container overflow-hidden panel">
            <div class="border-b border-line px-5 py-3.5">
                <SearchInput
                    v-model="filters.search"
                    placeholder="Search name or LGA"
                />
            </div>
            <ErrorState
                v-if="error && !loaded"
                :error="error"
                @retry="reload"
            />
            <SkeletonRows v-else-if="!loaded" :rows="4" />
            <EmptyState
                v-else-if="items.length === 0"
                icon="building"
                title="No facilities match"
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
                        v-for="facility in items"
                        :key="facility.id"
                        :class="[
                            'flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3 text-sm @3xl:grid',
                            template,
                        ]"
                    >
                        <div class="min-w-0 basis-full">
                            <p class="text-[15px] font-medium">
                                {{ facility.name }}
                            </p>
                            <p v-if="facility.address" class="text-soft">
                                {{ facility.address }}
                            </p>
                        </div>
                        <span class="text-soft">{{ facility.lga }}</span>
                        <span class="text-soft tabular-nums"
                            >{{ facility.staff_count ?? 0
                            }}<span class="@3xl:hidden"> staff</span></span
                        >
                        <span class="text-soft tabular-nums"
                            >{{ facility.patients_count ?? 0
                            }}<span class="@3xl:hidden"> patients</span></span
                        >
                        <span>
                            <AppBadge
                                :tone="facility.active ? 'brand' : 'neutral'"
                                >{{
                                    facility.active ? 'Active' : 'Inactive'
                                }}</AppBadge
                            >
                        </span>
                        <div class="ml-auto flex">
                            <AppButton
                                variant="ghost"
                                size="sm"
                                @click="edit(facility)"
                                >Edit</AppButton
                            >
                        </div>
                    </li>
                </ul>
            </template>
            <PaginationBar v-model="page" :meta="meta" />
        </section>

        <AppModal
            :open="open"
            :title="editing ? 'Edit facility' : 'Add facility'"
            size="sm"
            @close="open = false"
        >
            <form
                id="facility-form"
                class="flex flex-col gap-4"
                @submit.prevent="save"
            >
                <FormField
                    label="Name"
                    for="facility-name"
                    :error="errors.name"
                >
                    <input
                        id="facility-name"
                        v-model="fields.name"
                        v-focus
                        maxlength="255"
                        required
                        class="field-input"
                    />
                </FormField>
                <FormField
                    label="Local government area"
                    for="facility-lga"
                    :error="errors.lga"
                >
                    <input
                        id="facility-lga"
                        v-model="fields.lga"
                        maxlength="120"
                        required
                        class="field-input"
                    />
                </FormField>
                <FormField
                    label="Address"
                    for="facility-address"
                    optional
                    :error="errors.address"
                >
                    <input
                        id="facility-address"
                        v-model="fields.address"
                        maxlength="255"
                        class="field-input"
                    />
                </FormField>
                <ToggleSwitch v-model="fields.active" label="Active" />
            </form>
            <template #footer>
                <AppButton variant="secondary" @click="open = false"
                    >Cancel</AppButton
                >
                <AppButton
                    type="submit"
                    form="facility-form"
                    :loading="processing"
                    >Save</AppButton
                >
            </template>
        </AppModal>
    </div>
</template>
