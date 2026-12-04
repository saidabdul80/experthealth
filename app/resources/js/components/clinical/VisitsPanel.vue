<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import { useResource } from '@/composables/useResource';
import type { Paginated } from '@/lib/api';
import { formatDate } from '@/lib/format';
import { index as visitsApi } from '@/routes/api/patients/consultations';
import { show as consultationShow } from '@/routes/consultations';
import { show as patientShow } from '@/routes/patients';
import type { ConsultationSummary } from '@/types';

const props = defineProps<{ patientId: number; currentId: number }>();

const { data, loading, error } = useResource<Paginated<ConsultationSummary>>(
    () => visitsApi(props.patientId),
);

const others = computed(() =>
    (data.value?.data ?? []).filter((visit) => visit.id !== props.currentId),
);
const total = computed(() => Math.max(0, (data.value?.meta.total ?? 0) - 1));
</script>

<template>
    <PanelSection
        title="Other consultations"
        :count="data ? total : undefined"
        help="Each complaint has its own consultation, with its own findings, conversation and decision."
    >
        <p v-if="error" class="text-sm text-red-700">{{ error.message }}</p>
        <p v-else-if="loading && !data" class="text-sm text-soft">Loading</p>
        <p v-else-if="others.length === 0" class="text-sm text-soft">
            This is the first one on record.
        </p>
        <ul v-else class="-mx-2 flex flex-col">
            <li v-for="visit in others" :key="visit.id">
                <Link
                    :href="consultationShow.url(visit.id)"
                    class="flex flex-col gap-1 rounded-lg px-2 py-2 text-sm leading-snug transition-colors hover:bg-canvas"
                >
                    <span class="line-clamp-2 font-medium">{{
                        visit.diagnosis ?? visit.chief_complaint
                    }}</span>
                    <span
                        class="flex flex-wrap items-center gap-2 text-[13px] text-soft"
                    >
                        {{ formatDate(visit.created_at) }}
                        <StatusBadge
                            v-if="visit.status !== 'completed'"
                            :status="visit.status"
                            :label="visit.status_label"
                        />
                    </span>
                </Link>
            </li>
        </ul>
        <Link
            v-if="total > others.length"
            :href="patientShow.url(patientId)"
            class="mt-2 inline-block text-sm font-medium text-brand-700 hover:underline"
            >All consultations</Link
        >
    </PanelSection>
</template>
