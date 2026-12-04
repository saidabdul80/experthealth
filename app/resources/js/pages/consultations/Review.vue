<script setup lang="ts">
import { computed, ref } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import AppModal from '@/components/base/AppModal.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import AlertsPanel from '@/components/clinical/AlertsPanel.vue';
import AssessmentCard from '@/components/clinical/AssessmentCard.vue';
import DecisionForm from '@/components/clinical/DecisionForm.vue';
import DecisionRecord from '@/components/clinical/DecisionRecord.vue';
import FindingsSummary from '@/components/clinical/FindingsSummary.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import PatientBanner from '@/components/clinical/PatientBanner.vue';
import RulesPanel from '@/components/clinical/RulesPanel.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import type { ApiRoute, Wrapped } from '@/lib/api';
import { formatDateTime } from '@/lib/format';
import { referenceData } from '@/routes/api';
import {
    complete,
    release,
    show as consultationApi,
} from '@/routes/api/consultations';
import { show as consultationShow, summary } from '@/routes/consultations';
import type { Consultation, ReferenceData } from '@/types';

const assistant = useAssistant();

const props = defineProps<{ consultationId: number }>();

const { data, error, reload } = useResource<Wrapped<Consultation>>(() =>
    consultationApi(props.consultationId),
);
const reference = useResource<Wrapped<ReferenceData>>(() => referenceData());
const consultation = computed(() => data.value?.data ?? null);
const released = computed(() => !!consultation.value?.diagnosis?.released_at);

const amending = ref(false);
const confirming = ref<'complete' | 'release' | null>(null);
const working = ref(false);

function onSaved(value: Consultation): void {
    data.value = { data: value };
    toast.success(amending.value ? 'Amendment saved.' : 'Decision saved.');
    amending.value = false;
}

async function act(route: ApiRoute, message: string): Promise<void> {
    working.value = true;

    try {
        const result = await api<Wrapped<Consultation>>(route);
        data.value = { data: result.data };
        toast.success(message);
    } catch (failure) {
        const apiError = failure as ApiError;
        toast.error(Object.values(apiError.fields)[0] ?? apiError.message);
    } finally {
        working.value = false;
        confirming.value = null;
    }
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <PatientBanner
            v-if="consultation"
            sticky
            :patient="consultation.patient"
            page="Clinical review"
            :help="`The decision and responsibility are yours. Rules and ${assistant.short_name} suggestions are there to check against, not to follow.`"
            :back="{
                href: consultationShow.url(consultationId),
                label: 'Consultation',
            }"
        >
            <StatusBadge
                :status="consultation.status"
                :label="consultation.status_label"
            />
            <AppBadge v-if="released" tone="brand"
                >Released to patient</AppBadge
            >
            <AppButton
                v-if="consultation.diagnosis"
                variant="secondary"
                icon="print"
                :href="summary.url(consultation.id)"
                >Summary</AppButton
            >
        </PatientBanner>
        <PageHeader
            v-else
            title="Clinical review"
            :back="{
                href: consultationShow.url(consultationId),
                label: 'Consultation',
            }"
        />

        <div v-if="error && !consultation" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!consultation" class="panel"><SkeletonRows /></div>

        <div
            v-else
            class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_24rem]"
        >
            <div class="flex flex-col gap-5">
                <DecisionForm
                    v-if="
                        (consultation.permissions.sign_off || amending) &&
                        reference.data.value
                    "
                    :key="`${amending}-${consultation.diagnosis?.id ?? 0}`"
                    :consultation="consultation"
                    :reference="reference.data.value.data"
                    :amending="amending"
                    @saved="onSaved"
                    @cancel="amending = false"
                />

                <section v-else-if="consultation.diagnosis" class="panel p-5">
                    <DecisionRecord :diagnosis="consultation.diagnosis" />
                </section>

                <div v-else class="panel">
                    <EmptyState
                        icon="lock"
                        title="Sign-off permission needed"
                        text="A clinician with sign-off permission records the decision."
                    />
                </div>

                <section
                    v-if="
                        consultation.diagnosis &&
                        (consultation.permissions.sign_off ||
                            consultation.permissions.release) &&
                        !amending
                    "
                    class="flex flex-wrap items-center justify-between gap-4 panel p-5"
                >
                    <p
                        v-if="consultation.permissions.sign_off"
                        class="flex items-center gap-2 text-sm text-soft"
                    >
                        <AppIcon name="check" class="size-4 text-brand-700" />
                        Decision saved by
                        {{ consultation.diagnosis.reviewed_by }},
                        {{ formatDateTime(consultation.diagnosis.reviewed_at) }}
                    </p>
                    <p v-else class="text-sm text-soft">
                        {{
                            released
                                ? `Released ${formatDateTime(consultation.diagnosis.released_at)}`
                                : 'Not visible to the patient yet.'
                        }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <AppButton
                            v-if="consultation.permissions.sign_off"
                            icon="lock"
                            @click="confirming = 'complete'"
                            >Complete consultation</AppButton
                        >
                        <AppButton
                            v-if="consultation.permissions.amend"
                            variant="secondary"
                            icon="edit"
                            @click="amending = true"
                            >Amend</AppButton
                        >
                        <span
                            v-if="consultation.permissions.release && !released"
                            class="inline-flex items-center gap-2"
                        >
                            <AppButton
                                icon="send"
                                :disabled="
                                    !consultation.diagnosis.approved_advice
                                "
                                @click="confirming = 'release'"
                                >Release to patient</AppButton
                            >
                            <HelpTip
                                v-if="!consultation.diagnosis.approved_advice"
                                label="Release to patient"
                                text="Patients need written advice. Use Amend to add it, then release."
                            />
                        </span>
                    </div>
                </section>

                <section
                    v-if="consultation.previous_diagnoses.length"
                    class="panel p-5"
                >
                    <h2 class="mb-3 text-sm font-semibold">
                        Earlier decisions
                    </h2>
                    <details
                        v-for="item in consultation.previous_diagnoses"
                        :key="item.id"
                        class="border-t border-line py-3"
                    >
                        <summary class="cursor-pointer text-sm">
                            {{ item.diagnosis_text }}
                            <span class="text-faint">
                                {{ formatDateTime(item.reviewed_at) }}</span
                            >
                        </summary>
                        <DecisionRecord class="mt-3" :diagnosis="item" />
                    </details>
                </section>
            </div>

            <div class="flex flex-col gap-4">
                <AlertsPanel :alerts="consultation.picture.alerts" />
                <PanelSection title="Findings">
                    <FindingsSummary :consultation="consultation" />
                </PanelSection>
                <RulesPanel :rules="consultation.picture.rules" />
                <AssessmentCard :assessment="consultation.latest_assessment" />
            </div>

            <AppModal
                :open="confirming === 'complete'"
                title="Complete this consultation?"
                size="sm"
                @close="confirming = null"
            >
                <p class="text-sm text-pretty text-soft">
                    The record becomes read-only. Later changes need a dated
                    amendment.
                </p>
                <template #footer>
                    <AppButton variant="secondary" @click="confirming = null"
                        >Not yet</AppButton
                    >
                    <AppButton
                        :loading="working"
                        @click="
                            act(
                                complete(consultation.id),
                                'Consultation completed.',
                            )
                        "
                        >Complete consultation</AppButton
                    >
                </template>
            </AppModal>

            <AppModal
                :open="confirming === 'release'"
                title="Release to the patient?"
                size="sm"
                @close="confirming = null"
            >
                <p class="text-sm text-pretty text-soft">
                    The patient will see the diagnosis, your advice and any
                    referral. Reasoning, the management plan, rules and
                    {{ assistant.short_name }} output stay hidden.
                </p>
                <template #footer>
                    <AppButton variant="secondary" @click="confirming = null"
                        >Not yet</AppButton
                    >
                    <AppButton
                        :loading="working"
                        @click="
                            act(
                                release(consultation.id),
                                'Released to the patient.',
                            )
                        "
                        >Release to patient</AppButton
                    >
                </template>
            </AppModal>
        </div>
    </div>
</template>
