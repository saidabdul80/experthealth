<script setup lang="ts">
import { computed } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import BarList from '@/components/charts/BarList.vue';
import ColumnChart from '@/components/charts/ColumnChart.vue';
import StatStrip from '@/components/charts/StatStrip.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useResource } from '@/composables/useResource';
import type { Wrapped } from '@/lib/api';
import { formatDayMonth } from '@/lib/format';
import { facilities, reports } from '@/routes/admin';
import { reports as reportsApi } from '@/routes/api/admin';
import type { Report } from '@/types';

const assistant = useAssistant();

const { data, error, reload } = useResource<Wrapped<Report>>(() =>
    reportsApi(),
);
const report = computed(() => data.value?.data ?? null);

const stats = computed(() => {
    const totals = report.value?.totals;

    return totals
        ? [
              { label: 'Consultations', value: totals.consultations },
              { label: 'Completed', value: totals.completed },
              { label: 'Registered patients', value: totals.patients },
              {
                  label: 'Active facilities',
                  value: totals.facilities,
                  href: facilities.url(),
              },
          ]
        : [];
});
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Dashboard"
            help="Totals for all facilities over the last twelve weeks. Administrators never see individual clinical records."
        >
            <AppButton variant="secondary" icon="chart" :href="reports.url()"
                >Open reports</AppButton
            >
        </PageHeader>

        <div v-if="error && !report" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!report" class="panel"><SkeletonRows /></div>

        <template v-else>
            <StatStrip :stats="stats" />

            <ColumnChart
                title="Consultations per week"
                :data="report.by_week"
                value-label="consultations"
                :format-label="formatDayMonth"
                help="Each column is a week, labelled with its Monday."
            />

            <div class="grid gap-6 lg:grid-cols-3">
                <BarList
                    title="Reviewed diagnoses"
                    :data="report.diseases"
                    :limit="5"
                    value-label="diagnoses"
                    :help="`Clinician decisions in this period, not ${assistant.short_name} suggestions.`"
                />
                <BarList
                    title="By facility"
                    :data="report.by_facility"
                    :limit="5"
                    value-label="consultations"
                />
                <BarList
                    title="By status"
                    :data="report.by_status"
                    value-label="consultations"
                />
            </div>
        </template>
    </div>
</template>
