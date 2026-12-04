<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import StatStrip from '@/components/charts/StatStrip.vue';
import ConsultationList from '@/components/clinical/ConsultationList.vue';
import TriageCard from '@/components/clinical/TriageCard.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useResource } from '@/composables/useResource';
import type { Wrapped } from '@/lib/api';
import { formatLongDay } from '@/lib/format';
import { dashboard as dashboardRoute } from '@/routes/api';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as patientsIndex } from '@/routes/patients';
import type { ConsultationSummary } from '@/types';

const assistant = useAssistant();

type Dashboard = {
    counts: {
        patients: number;
        open: number;
        awaiting_review: number;
        completed_this_week: number;
    };
    urgent: ConsultationSummary[];
    awaiting_review: ConsultationSummary[];
    recent: ConsultationSummary[];
};

const { user } = useCurrentUser();
const { data, error, reload } = useResource<Wrapped<Dashboard>>(() =>
    dashboardRoute(),
);
const dashboard = computed(() => data.value?.data ?? null);

// Set in the browser so the server's clock never decides the date shown.
const today = ref('');
onMounted(() => {
    today.value = formatLongDay(new Date());
});

const subtitle = computed(() =>
    [user.value?.facility?.name, today.value].filter(Boolean).join(', '),
);

const stats = computed(() => {
    const counts = dashboard.value?.counts;

    return counts
        ? [
              {
                  label: 'Open consultations',
                  value: counts.open,
                  href: consultationsIndex.url(),
              },
              {
                  label: 'Awaiting review',
                  value: counts.awaiting_review,
                  attention: counts.awaiting_review > 0,
              },
              {
                  label: 'Completed this week',
                  value: counts.completed_this_week,
              },
              {
                  label: 'Registered patients',
                  value: counts.patients,
                  href: patientsIndex.url(),
              },
          ]
        : [];
});
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader :title="`Hello, ${user?.name ?? ''}`" :subtitle="subtitle">
            <AppButton icon="plus" :href="patientsIndex.url()"
                >New consultation</AppButton
            >
        </PageHeader>

        <ErrorState v-if="error && !dashboard" :error="error" @retry="reload" />
        <div v-else-if="!dashboard" class="panel"><SkeletonRows /></div>

        <template v-else>
            <section class="flex flex-col gap-3">
                <h2 class="flex items-center gap-2 text-lg font-semibold">
                    Needs urgent attention
                    <HelpTip
                        label="Needs urgent attention"
                        :text="`Open consultations whose last assessment was prompt or emergency. Safety checks set this level, with or without the ${assistant.short_name}.`"
                    />
                </h2>
                <div
                    v-if="dashboard.urgent.length"
                    class="grid gap-4 sm:grid-cols-[repeat(auto-fit,minmax(20rem,1fr))]"
                >
                    <TriageCard
                        v-for="item in dashboard.urgent"
                        :key="item.id"
                        :consultation="item"
                    />
                </div>
                <p v-else class="panel px-5 py-4 text-sm text-soft">
                    No open consultation is flagged.
                </p>
            </section>

            <StatStrip :stats="stats" />

            <div
                class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]"
            >
                <section class="overflow-hidden panel">
                    <h2 class="px-5 pt-4 pb-2 font-semibold">
                        Your recent consultations
                    </h2>
                    <ConsultationList
                        v-if="dashboard.recent.length"
                        :consultations="dashboard.recent"
                    />
                    <EmptyState
                        v-else
                        icon="clipboard"
                        title="No consultations yet"
                        text="Choose a patient to start one."
                    />
                </section>

                <section class="overflow-hidden panel">
                    <h2
                        class="flex items-center gap-2 px-5 pt-4 pb-2 font-semibold"
                    >
                        Awaiting clinical review
                        <HelpTip
                            label="Awaiting clinical review"
                            text="A decision is drafted or requested. A staff member with sign-off permission can complete it."
                        />
                    </h2>
                    <ConsultationList
                        v-if="dashboard.awaiting_review.length"
                        :consultations="dashboard.awaiting_review"
                    />
                    <EmptyState
                        v-else
                        icon="clipboard"
                        title="Nothing is waiting for review"
                    />
                </section>
            </div>
        </template>
    </div>
</template>
