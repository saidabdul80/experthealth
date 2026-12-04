<script setup lang="ts">
import { computed, reactive } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import BarList from '@/components/charts/BarList.vue';
import ColumnChart from '@/components/charts/ColumnChart.vue';
import StatStrip from '@/components/charts/StatStrip.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useResource } from '@/composables/useResource';
import type { Paginated, Wrapped } from '@/lib/api';
import { formatDayMonth } from '@/lib/format';
import { reports as reportsApi } from '@/routes/api/admin';
import { index as facilitiesApi } from '@/routes/api/admin/facilities';
import type { Facility, Report } from '@/types';

const assistant = useAssistant();

function isoDate(date: Date): string {
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

const start = new Date();
start.setDate(start.getDate() - ((start.getDay() + 6) % 7) - 77);

const filters = reactive({
    from: isoDate(start),
    to: isoDate(new Date()),
    facility_id: '',
});

const { data, loading, error, reload } = useResource<Wrapped<Report>>(() =>
    reportsApi({
        query: {
            from: filters.from || undefined,
            to: filters.to || undefined,
            facility_id: filters.facility_id || undefined,
        },
    }),
);
const facilities = useResource<Paginated<Facility>>(() =>
    facilitiesApi({ query: { per_page: 200 } }),
);
const report = computed(() => data.value?.data ?? null);

const latency = computed(() => {
    const value = report.value?.ai.average_latency_ms;

    return value === null || value === undefined
        ? 'No data'
        : `${(value / 1000).toFixed(1)} s`;
});

const usage = computed(() => {
    const ai = report.value?.ai;

    return ai
        ? [
              {
                  label: 'Requests',
                  value: ai.requests,
                  help: 'Excludes hand-written demo fixtures.',
              },
              { label: 'Failed', value: ai.failed },
              { label: 'Input tokens', value: ai.input_tokens },
              { label: 'Output tokens', value: ai.output_tokens },
              { label: 'Average time', value: latency.value },
          ]
        : [];
});
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Reports"
            help="Totals only. Small groups can still point to a person, so do not share figures for a single facility outside the project."
        />

        <div class="flex flex-wrap items-end gap-3">
            <label class="flex flex-col gap-1">
                <span class="eyebrow">From</span>
                <input
                    v-model="filters.from"
                    type="date"
                    :max="filters.to"
                    class="field-input w-auto"
                />
            </label>
            <label class="flex flex-col gap-1">
                <span class="eyebrow">To</span>
                <input
                    v-model="filters.to"
                    type="date"
                    :min="filters.from"
                    class="field-input w-auto"
                />
            </label>
            <label class="flex flex-col gap-1">
                <span class="eyebrow">Facility</span>
                <select
                    v-model="filters.facility_id"
                    class="field-input w-auto"
                >
                    <option value="">All facilities</option>
                    <option
                        v-for="facility in facilities.data.value?.data ?? []"
                        :key="facility.id"
                        :value="String(facility.id)"
                    >
                        {{ facility.name }}
                    </option>
                </select>
            </label>
        </div>

        <p
            v-if="error && report"
            class="flex items-center gap-2 text-sm text-red-700"
            role="alert"
        >
            <AppIcon name="alert" class="size-4" />{{ error.message }}
        </p>
        <div v-if="error && !report" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!report" class="panel"><SkeletonRows /></div>

        <div
            v-else
            :class="[
                'flex flex-col gap-6 transition-opacity',
                loading && 'opacity-60',
            ]"
        >
            <div class="grid gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                <ColumnChart
                    title="Consultations per week"
                    :data="report.by_week"
                    value-label="consultations"
                    :format-label="formatDayMonth"
                    help="Each column is a week, labelled with its Monday."
                />
                <BarList
                    title="Consultations by status"
                    :data="report.by_status"
                    value-label="consultations"
                />
            </div>
            <div class="grid gap-6 xl:grid-cols-3">
                <BarList
                    title="Reviewed diagnoses"
                    :data="report.diseases"
                    value-label="diagnoses"
                    :help="`Clinician decisions, not ${assistant.short_name} suggestions.`"
                />
                <BarList
                    title="By facility"
                    :data="report.by_facility"
                    value-label="consultations"
                    help="All facilities for the chosen dates, whatever facility is selected."
                />
                <BarList
                    :title="`Use of ${assistant.short_name} suggestions`"
                    :data="report.reviews"
                    value-label="decisions"
                    help="How clinicians used the suggestion when signing off. This is not a measure of accuracy."
                />
            </div>

            <section class="flex flex-col gap-3">
                <h2 class="text-lg font-semibold">
                    {{ assistant.short_name }} usage
                </h2>
                <StatStrip :stats="usage" />
            </section>
        </div>
    </div>
</template>
