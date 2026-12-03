<script setup lang="ts">
import { computed } from 'vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import VisitTimeline from '@/components/clinical/VisitTimeline.vue';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useList } from '@/composables/useList';
import { useResource } from '@/composables/useResource';
import type { Wrapped } from '@/lib/api';
import { capitalize, formatDate } from '@/lib/format';
import { me as portalProfile } from '@/routes/api/patient';
import { index as portalVisits } from '@/routes/api/patient/consultations';
import { show as visitShow } from '@/routes/portal/visits';
import type { PortalProfile, PortalVisit } from '@/types';

const { user } = useCurrentUser();
const profile = useResource<Wrapped<PortalProfile>>(() => portalProfile());
const { items, meta, page, loaded, error, reload } = useList<
    PortalVisit,
    Record<string, never>
>(portalVisits(), {});

const timeline = computed(() =>
    items.value.map((visit) => ({
        id: visit.id,
        href: visitShow.url(visit.id),
        date: visit.date,
        title: visit.diagnosis ?? 'Visit',
        subtitle: visit.facility,
    })),
);

const details = computed(() => {
    const value = profile.data.value?.data;

    return value
        ? [
              { label: 'Patient number', value: value.patient_number },
              {
                  label: 'Date of birth',
                  value: formatDate(value.date_of_birth),
              },
              { label: 'Sex', value: capitalize(value.sex) },
              { label: 'Phone', value: value.phone ?? 'Not recorded' },
              { label: 'Address', value: value.address ?? 'Not recorded' },
              { label: 'Clinic', value: value.facility },
          ]
        : [];
});
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            :title="`Hello, ${user?.name ?? ''}`"
            :subtitle="profile.data.value?.data.facility"
        />

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <section class="overflow-hidden panel">
                <header class="px-5 pt-4 pb-1">
                    <h2 class="font-semibold">Your visits</h2>
                </header>
                <ErrorState
                    v-if="error && !loaded"
                    :error="error"
                    @retry="reload"
                />
                <SkeletonRows v-else-if="!loaded" :rows="3" />
                <EmptyState
                    v-else-if="items.length === 0"
                    icon="heart"
                    title="Nothing to show yet"
                    text="Visits appear here after your clinician reviews and releases them."
                />
                <VisitTimeline v-else :items="timeline" />
                <PaginationBar v-model="page" :meta="meta" />
            </section>

            <PanelSection
                title="Your details"
                help="Ask your clinic to correct anything that is wrong."
            >
                <SkeletonRows v-if="!profile.data.value" :rows="2" />
                <dl v-else class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div v-for="item in details" :key="item.label">
                        <dt class="eyebrow">{{ item.label }}</dt>
                        <dd>{{ item.value }}</dd>
                    </div>
                </dl>
            </PanelSection>
        </div>
    </div>
</template>
