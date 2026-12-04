<script setup lang="ts">
import AppButton from '@/components/base/AppButton.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import ToggleSwitch from '@/components/base/ToggleSwitch.vue';
import ConsultationList from '@/components/clinical/ConsultationList.vue';
import { useList } from '@/composables/useList';
import { useOptions } from '@/composables/useOptions';
import { index as consultationsApi } from '@/routes/api/consultations';
import { index as patientsIndex } from '@/routes/patients';
import type { ConsultationSummary } from '@/types';

const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    ConsultationSummary,
    { search: string; status: string; mine: boolean }
>(consultationsApi(), { search: '', status: '', mine: false });

const statuses = useOptions('consultation_statuses');
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader title="Consultations">
            <AppButton icon="plus" :href="patientsIndex.url()"
                >New consultation</AppButton
            >
        </PageHeader>

        <section class="overflow-hidden panel">
            <div
                class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3.5"
            >
                <SearchInput
                    v-model="filters.search"
                    placeholder="Search patient or complaint"
                />
                <label>
                    <span class="sr-only">Status</span>
                    <select v-model="filters.status" class="field-input w-auto">
                        <option value="">All statuses</option>
                        <option
                            v-for="option in statuses"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </label>
                <ToggleSwitch v-model="filters.mine" label="Only mine" />
            </div>
            <ErrorState
                v-if="error && !loaded"
                :error="error"
                @retry="reload"
            />
            <SkeletonRows v-else-if="!loaded" :rows="8" />
            <EmptyState
                v-else-if="items.length === 0"
                icon="clipboard"
                title="No consultations match"
                text="Change the filters, or start one from a patient's record."
            />
            <ConsultationList
                v-else
                :consultations="items"
                :class="['transition-opacity', loading && 'opacity-60']"
            />
            <PaginationBar v-model="page" :meta="meta" />
        </section>
    </div>
</template>
