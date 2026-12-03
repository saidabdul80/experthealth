<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import AvatarMark from '@/components/base/AvatarMark.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import ListHeader from '@/components/base/ListHeader.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import PatientForm from '@/components/clinical/PatientForm.vue';
import { useList } from '@/composables/useList';
import { formatDate } from '@/lib/format';
import { index as patientsApi } from '@/routes/api/patients';
import { show as patientShow } from '@/routes/patients';
import type { Patient } from '@/types';

const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    Patient,
    { search: string }
>(patientsApi(), { search: '' });

const registering = ref(false);

const columns = [
    'Patient',
    'Number',
    'Age and sex',
    'Visits',
    'Last visit',
    '',
];
const template = '@3xl:grid-cols-[minmax(0,1fr)_8rem_9rem_4rem_8rem_1rem]';
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Patients"
            help="Only patients registered at your facility are listed."
        >
            <AppButton icon="plus" @click="registering = true"
                >Register patient</AppButton
            >
        </PageHeader>

        <section class="@container overflow-hidden panel">
            <div class="border-b border-line px-5 py-3.5">
                <SearchInput
                    v-model="filters.search"
                    placeholder="Search name or number"
                />
            </div>
            <ErrorState
                v-if="error && !loaded"
                :error="error"
                @retry="reload"
            />
            <SkeletonRows v-else-if="!loaded" :rows="8" />
            <EmptyState
                v-else-if="items.length === 0"
                icon="users"
                :title="
                    filters.search ? 'No matching patient' : 'No patients yet'
                "
                :text="
                    filters.search
                        ? 'Check the spelling, or register a new patient.'
                        : 'Register the first patient for this facility.'
                "
            />
            <template v-else>
                <ListHeader :columns="columns" :class="template" />
                <ul
                    :class="[
                        'divide-y divide-line transition-opacity',
                        loading && 'opacity-60',
                    ]"
                >
                    <li v-for="patient in items" :key="patient.id">
                        <Link
                            :href="patientShow.url(patient.id)"
                            :class="[
                                'group flex items-center gap-x-5 px-5 py-3 text-sm transition-colors hover:bg-canvas @3xl:grid',
                                template,
                            ]"
                        >
                            <div
                                class="flex min-w-0 flex-1 items-center gap-3.5"
                            >
                                <AvatarMark :name="patient.name" />
                                <div class="min-w-0">
                                    <p class="truncate text-[15px] font-medium">
                                        {{ patient.name }}
                                    </p>
                                    <p class="truncate text-soft @3xl:hidden">
                                        <span class="mono-id">{{
                                            patient.patient_number
                                        }}</span
                                        >, {{ patient.age }},
                                        {{ patient.sex }}
                                    </p>
                                </div>
                                <AppBadge
                                    v-if="patient.has_portal_account"
                                    tone="brand"
                                    class="hidden @3xl:inline-flex"
                                    >Portal</AppBadge
                                >
                            </div>
                            <span class="hidden mono-id text-soft @3xl:block">{{
                                patient.patient_number
                            }}</span>
                            <span class="hidden text-soft @3xl:block"
                                >{{ patient.age }}, {{ patient.sex }}</span
                            >
                            <span
                                class="hidden text-soft tabular-nums @3xl:block"
                                >{{ patient.consultations_count ?? 0 }}</span
                            >
                            <span class="hidden text-soft @3xl:block">{{
                                formatDate(patient.last_visit_at) || 'None'
                            }}</span>
                            <AppIcon
                                name="chevron-right"
                                class="size-4 text-faint transition-transform group-hover:translate-x-0.5"
                            />
                        </Link>
                    </li>
                </ul>
            </template>
            <PaginationBar v-model="page" :meta="meta" />
        </section>

        <PatientForm
            :open="registering"
            @close="registering = false"
            @saved="router.visit(patientShow.url($event.id))"
        />
    </div>
</template>
