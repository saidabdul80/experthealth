<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, useTemplateRef } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import UrgencyBadge from '@/components/base/UrgencyBadge.vue';
import AlertsPanel from '@/components/clinical/AlertsPanel.vue';
import AssessmentCard from '@/components/clinical/AssessmentCard.vue';
import ChatPanel from '@/components/clinical/ChatPanel.vue';
import PatientBanner from '@/components/clinical/PatientBanner.vue';
import PatientContext from '@/components/clinical/PatientContext.vue';
import RulesPanel from '@/components/clinical/RulesPanel.vue';
import VitalsStrip from '@/components/clinical/VitalsStrip.vue';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import type { Wrapped } from '@/lib/api';
import { plural } from '@/lib/format';
import { referenceData } from '@/routes/api';
import {
    show as consultationApi,
    update as updateConsultation,
} from '@/routes/api/consultations';
import {
    create as consultationCreate,
    review,
    summary,
} from '@/routes/consultations';
import { show as patientShow } from '@/routes/patients';
import type { Consultation, ConsultationAction, ReferenceData } from '@/types';

const props = defineProps<{ consultationId: number }>();

const { canSignOff } = useCurrentUser();
const { data, error, reload } = useResource<Wrapped<Consultation>>(() =>
    consultationApi(props.consultationId),
);
const reference = useResource<Wrapped<ReferenceData>>(() => referenceData());
const consultation = computed(() => data.value?.data ?? null);

const alerts = computed(() => consultation.value?.picture.alerts ?? []);
const hasEmergency = computed(() =>
    alerts.value.some((alert) => alert.urgency === 'emergency_review'),
);

function update(value: Consultation): void {
    data.value = { data: value };
}

const requesting = ref(false);
const chatRunning = ref(false);

async function requestReview(): Promise<void> {
    requesting.value = true;

    try {
        const result = await api<Wrapped<Consultation>>(
            updateConsultation(props.consultationId),
            { status: 'awaiting_review' },
        );
        update(result.data);
        toast.success('Sent for clinical review.');
    } catch (failure) {
        toast.error((failure as ApiError).message);
    } finally {
        requesting.value = false;
    }
}

const vitals = useTemplateRef('vitals');
const context = useTemplateRef('context');

/** Opens the step that a reply pointed to. */
function act(action: ConsultationAction): void {
    const steps: Record<ConsultationAction, () => unknown> = {
        none: () => undefined,
        record_vitals: () => vitals.value?.record(),
        edit_symptoms: () => context.value?.edit('symptoms'),
        edit_notes: () => context.value?.edit('notes'),
        add_investigation: () => context.value?.addInvestigation(),
        request_review: requestReview,
        clinical_review: () => router.visit(review.url(props.consultationId)),
    };

    steps[action]();
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <PatientBanner
            v-if="consultation"
            sticky
            :patient="consultation.patient"
            page="Consultation"
            :back="{
                href: patientShow.url(consultation.patient.id),
                label: 'Patient record',
            }"
        >
            <UrgencyBadge :urgency="consultation.picture.urgency" />
            <StatusBadge
                :status="consultation.status"
                :label="consultation.status_label"
            />
            <AppButton
                variant="secondary"
                icon="plus"
                title="New consultation"
                :href="consultationCreate.url(consultation.patient.id)"
                ><span class="lg:max-[87rem]:sr-only"
                    >New consultation</span
                ></AppButton
            >
            <AppButton
                v-if="consultation.status === 'completed'"
                variant="secondary"
                icon="file"
                :href="summary.url(consultation.id)"
                >Summary</AppButton
            >
            <AppButton
                v-if="canSignOff"
                icon="check"
                :href="review.url(consultation.id)"
                >{{
                    consultation.status === 'completed'
                        ? 'Decision'
                        : 'Clinical review'
                }}</AppButton
            >
            <AppButton
                v-else-if="
                    consultation.permissions.update &&
                    consultation.status !== 'awaiting_review'
                "
                icon="send"
                :loading="requesting"
                @click="requestReview"
                >Request review</AppButton
            >

            <template v-if="alerts.length" #alerts>
                <a
                    href="#safety-alerts"
                    :class="[
                        'flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm transition-colors',
                        hasEmergency
                            ? 'bg-red-700 text-white hover:bg-red-800'
                            : 'bg-amber-100 text-amber-950 hover:bg-amber-200',
                    ]"
                >
                    <AppIcon name="alert" />
                    <span class="min-w-0 flex-1">
                        <span class="font-semibold"
                            >{{ plural(alerts.length, 'safety alert') }}:</span
                        >
                        {{ alerts.map((alert) => alert.title).join('; ') }}
                    </span>
                    <AppIcon name="chevron-right" class="size-4" />
                </a>
            </template>
        </PatientBanner>
        <PageHeader v-else title="Consultation" />

        <div v-if="error && !consultation" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!consultation" class="panel"><SkeletonRows /></div>

        <template v-else>
            <VitalsStrip
                ref="vitals"
                :consultation="consultation"
                @updated="update"
            />

            <!-- Three columns only when the conversation keeps a readable width. -->
            <div class="@container">
                <div
                    class="grid items-start gap-5 @3xl:grid-cols-[17rem_minmax(0,1fr)] @3xl:grid-rows-[auto_1fr] @min-[68rem]:grid-cols-[18rem_minmax(0,1fr)_22rem] @min-[68rem]:grid-rows-none"
                >
                    <PatientContext
                        ref="context"
                        class="@3xl:row-span-2 @min-[68rem]:row-span-1"
                        :consultation="consultation"
                        :reference="reference.data.value?.data ?? null"
                        @updated="update"
                    />
                    <ChatPanel
                        :class="[
                            'h-[38rem] max-h-[80dvh] @min-[68rem]:sticky @min-[68rem]:h-[calc(100dvh-16.5rem-var(--banner))] @min-[68rem]:max-h-none @min-[68rem]:min-h-[30rem]',
                            alerts.length
                                ? '@min-[68rem]:top-[calc(var(--banner)+11rem)]'
                                : '@min-[68rem]:top-[calc(var(--banner)+7.75rem)]',
                        ]"
                        :consultation-id="consultation.id"
                        :read-only="!consultation.permissions.update"
                        @updated="update"
                        @running="chatRunning = $event"
                        @action="act"
                    />
                    <div
                        class="flex flex-col gap-5 @3xl:col-start-2 @min-[68rem]:col-start-3"
                    >
                        <AlertsPanel
                            class="scroll-mt-48"
                            :alerts="consultation.picture.alerts"
                        />
                        <RulesPanel :rules="consultation.picture.rules" />
                        <AssessmentCard
                            :updating="chatRunning"
                            :assessment="consultation.latest_assessment"
                        />
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
