<script setup lang="ts">
import { computed } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useResource } from '@/composables/useResource';
import type { Wrapped } from '@/lib/api';
import { formatDate } from '@/lib/format';
import { dashboard } from '@/routes';
import { show as portalVisit } from '@/routes/api/patient/consultations';
import type { PortalVisit } from '@/types';

const props = defineProps<{ consultationId: number }>();

const { user } = useCurrentUser();
const { data, error, reload } = useResource<Wrapped<PortalVisit>>(() =>
    portalVisit(props.consultationId),
);
const visit = computed(() => data.value?.data ?? null);

function print(): void {
    window.print();
}
</script>

<template>
    <div class="flex max-w-2xl flex-col gap-6">
        <PageHeader
            :title="visit ? `Visit on ${formatDate(visit.date)}` : 'Visit'"
            :subtitle="visit?.facility"
            :back="{ href: dashboard.url(), label: 'Your visits' }"
        >
            <AppButton
                v-if="visit"
                variant="secondary"
                icon="print"
                @click="print"
                >Print</AppButton
            >
        </PageHeader>

        <div v-if="error && !visit" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!visit" class="panel"><SkeletonRows /></div>

        <article
            v-else
            class="flex flex-col gap-6 panel p-6 leading-relaxed print:border-0 print:p-0"
        >
            <p class="hidden text-sm print:block">{{ user?.name }}</p>
            <div>
                <p class="eyebrow">Reason for visit</p>
                <p class="whitespace-pre-line">{{ visit.chief_complaint }}</p>
            </div>
            <div>
                <p class="eyebrow">Diagnosis</p>
                <p class="text-lg font-semibold">{{ visit.diagnosis }}</p>
            </div>
            <div class="rounded-xl bg-brand-50 p-4">
                <p class="eyebrow text-brand-800">Advice from your clinician</p>
                <p class="mt-1 whitespace-pre-line">
                    {{ visit.approved_advice }}
                </p>
            </div>
            <div v-if="visit.referral">
                <p class="eyebrow">Referral</p>
                <p class="whitespace-pre-line">{{ visit.referral }}</p>
            </div>
            <p class="border-t border-line pt-4 text-sm text-soft">
                Reviewed by {{ visit.clinician }}. If you feel worse, return to
                the clinic or go to the nearest hospital.
            </p>
        </article>
    </div>
</template>
