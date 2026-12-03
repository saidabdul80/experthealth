<script setup lang="ts">
import { computed } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import DecisionRecord from '@/components/clinical/DecisionRecord.vue';
import FindingsSummary from '@/components/clinical/FindingsSummary.vue';
import { useResource } from '@/composables/useResource';
import type { Wrapped } from '@/lib/api';
import { formatDate, formatFullDateTime } from '@/lib/format';
import { show as consultationApi } from '@/routes/api/consultations';
import { show as consultationShow } from '@/routes/consultations';
import type { Consultation } from '@/types';

const props = defineProps<{ consultationId: number }>();

const { data, error, reload } = useResource<Wrapped<Consultation>>(() =>
    consultationApi(props.consultationId),
);
const consultation = computed(() => data.value?.data ?? null);

function print(): void {
    window.print();
}
</script>

<template>
    <div class="flex max-w-3xl flex-col gap-6">
        <PageHeader
            title="Consultation summary"
            :back="{
                href: consultationShow.url(consultationId),
                label: 'Consultation',
            }"
        >
            <AppButton v-if="consultation" icon="print" @click="print"
                >Print</AppButton
            >
        </PageHeader>

        <div v-if="error && !consultation" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!consultation" class="panel"><SkeletonRows /></div>

        <article
            v-else
            class="flex flex-col gap-6 panel p-6 sm:p-8 print:border-0 print:p-0"
        >
            <header
                class="flex flex-wrap justify-between gap-4 border-b border-line pb-5"
            >
                <div>
                    <p class="text-lg font-semibold">
                        {{ consultation.patient.name }}
                    </p>
                    <p class="text-sm text-soft">
                        {{ consultation.patient.patient_number }} ·
                        {{ consultation.patient.age }},
                        {{ consultation.patient.sex }} · born
                        {{ formatDate(consultation.patient.date_of_birth) }}
                    </p>
                </div>
                <div class="text-sm text-soft sm:text-right">
                    <p class="font-medium text-ink">
                        {{ consultation.facility }}
                    </p>
                    <p>{{ formatFullDateTime(consultation.created_at) }}</p>
                    <p>Seen by {{ consultation.staff }}</p>
                </div>
            </header>

            <p
                v-if="consultation.status !== 'completed'"
                class="rounded-xl bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900"
            >
                Draft. This consultation has not been completed.
            </p>

            <section class="flex flex-col gap-3">
                <h2 class="text-sm font-semibold">Findings</h2>
                <FindingsSummary :consultation="consultation" />
            </section>

            <section
                v-if="consultation.picture.alerts.length"
                class="flex flex-col gap-2 text-sm"
            >
                <h2 class="font-semibold">Safety alerts</h2>
                <ul class="list-disc pl-5">
                    <li
                        v-for="alert in consultation.picture.alerts"
                        :key="alert.code"
                    >
                        {{ alert.title }}
                    </li>
                </ul>
            </section>

            <section
                v-if="consultation.diagnosis"
                class="flex flex-col gap-3 border-t border-line pt-5"
            >
                <h2 class="text-sm font-semibold">Clinical decision</h2>
                <DecisionRecord :diagnosis="consultation.diagnosis" />
            </section>

            <footer class="border-t border-line pt-4 text-xs text-faint">
                Academic prototype using synthetic data. Not a medical record
                and not for clinical use.
            </footer>
        </article>
    </div>
</template>
