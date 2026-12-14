<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import FormField from '@/components/base/FormField.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import TemporaryPassword from '@/components/base/TemporaryPassword.vue';
import UrgencyBadge from '@/components/base/UrgencyBadge.vue';
import MedicalHistoryPanel from '@/components/clinical/MedicalHistoryPanel.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import PatientBanner from '@/components/clinical/PatientBanner.vue';
import PatientForm from '@/components/clinical/PatientForm.vue';
import VisitTimeline from '@/components/clinical/VisitTimeline.vue';
import { useApiForm } from '@/composables/useApiForm';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useList } from '@/composables/useList';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import type { Wrapped } from '@/lib/api';
import { formatDate } from '@/lib/format';
import {
    destroy as destroyPatient,
    show as patientApi,
} from '@/routes/api/patients';
import { index as patientConsultations } from '@/routes/api/patients/consultations';
import { store as storePortalAccount } from '@/routes/api/patients/portal-account';
import {
    create as consultationCreate,
    show as consultationShow,
} from '@/routes/consultations';
import { index as patientsIndex } from '@/routes/patients';
import type {
    ConsultationStatus,
    ConsultationSummary,
    Patient,
    Urgency,
} from '@/types';

const props = defineProps<{ patientId: number }>();

const { canSignOff, canPermission } = useCurrentUser();
const canManageConsultations = canPermission('consultations.manage');
const { data, error, reload } = useResource<Wrapped<Patient>>(() =>
    patientApi(props.patientId),
);
const patient = computed(() => data.value?.data ?? null);

const visits = useList<ConsultationSummary, Record<string, never>>(
    patientConsultations(props.patientId),
    {},
);

const timeline = computed(() =>
    visits.items.value.map((item) => ({
        id: item.id,
        href: consultationShow.url(item.id),
        date: item.created_at,
        title: item.diagnosis ?? item.chief_complaint,
        subtitle: item.staff ?? null,
        open: item.status !== 'completed',
    })),
);

function visit(id: number): ConsultationSummary | undefined {
    return visits.items.value.find((item) => item.id === id);
}

function statusOf(id: number): ConsultationStatus {
    return visit(id)?.status ?? 'draft';
}

/** Only an open consultation that was flagged shows its urgency. */
function urgencyOf(id: number): Urgency | null {
    const item = visit(id);
    const flagged =
        item?.urgency === 'emergency_review' ||
        item?.urgency === 'prompt_review';

    return item && item.status !== 'completed' && flagged
        ? (item.urgency ?? null)
        : null;
}

const editing = ref(false);
const deleting = ref(false);
const portalOpen = ref(false);
const credentials = ref<{ email: string; temporary_password: string } | null>(
    null,
);
const portal = useApiForm(() => ({ email: '' }));

function openPortal(): void {
    credentials.value = null;
    portal.reset();
    portalOpen.value = true;
}

async function createPortal(): Promise<void> {
    const result = await portal.submit<
        Wrapped<{ email: string; temporary_password: string }>
    >(storePortalAccount(props.patientId));

    if (result) {
        credentials.value = result.data;
        void reload();
    }
}

async function remove(): Promise<void> {
    try {
        await api(destroyPatient(props.patientId));
        toast.success('Patient removed.');
        router.visit(patientsIndex.url());
    } catch (failure) {
        toast.error((failure as ApiError).message);
        deleting.value = false;
    }
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <PatientBanner
            v-if="patient"
            :patient="patient"
            :back="{ href: patientsIndex.url(), label: 'Patients' }"
        >
            <AppButton variant="secondary" icon="edit" @click="editing = true"
                >Edit</AppButton
            >
            <AppButton
                v-if="canManageConsultations"
                icon="plus"
                :href="consultationCreate.url(patient.id)"
                >New consultation</AppButton
            >
        </PatientBanner>
        <PageHeader
            v-else
            title="Patient"
            :back="{ href: patientsIndex.url(), label: 'Patients' }"
        />

        <div v-if="error && !patient" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!patient" class="panel"><SkeletonRows /></div>

        <div
            v-else
            class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]"
        >
            <section class="overflow-hidden panel">
                <h2 class="px-5 pt-4 pb-1 font-semibold">Consultations</h2>
                <SkeletonRows v-if="!visits.loaded.value" :rows="3" />
                <EmptyState
                    v-else-if="visits.items.value.length === 0"
                    icon="clipboard"
                    title="No consultations yet"
                />
                <VisitTimeline
                    v-else
                    :items="timeline"
                    :interactive="canManageConsultations"
                >
                    <template #badges="{ item }">
                        <UrgencyBadge
                            v-if="urgencyOf(item.id)"
                            :urgency="urgencyOf(item.id)!"
                        />
                        <StatusBadge
                            v-if="item.open"
                            :status="statusOf(item.id)"
                        />
                    </template>
                </VisitTimeline>
                <PaginationBar
                    v-model="visits.page.value"
                    :meta="visits.meta.value"
                />
                <div
                    v-if="
                        canSignOff &&
                        visits.loaded.value &&
                        visits.items.value.length === 0
                    "
                    class="border-t border-line px-5 py-3"
                >
                    <AppButton
                        variant="ghost"
                        size="sm"
                        icon="trash"
                        @click="deleting = true"
                        >Remove patient record</AppButton
                    >
                </div>
            </section>

            <div class="flex flex-col gap-4">
                <PanelSection title="Details">
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                        <div>
                            <dt class="eyebrow">Date of birth</dt>
                            <dd>{{ formatDate(patient.date_of_birth) }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Phone</dt>
                            <dd>{{ patient.phone ?? 'Not recorded' }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Address</dt>
                            <dd>{{ patient.address ?? 'Not recorded' }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Registered</dt>
                            <dd>{{ formatDate(patient.created_at) }}</dd>
                        </div>
                    </dl>
                </PanelSection>

                <MedicalHistoryPanel :patient="patient" @changed="reload" />

                <PanelSection
                    title="Patient portal"
                    help="Gives the patient a read-only account. They see only consultations a clinician has released to them."
                >
                    <p
                        v-if="patient.has_portal_account"
                        class="text-sm text-soft"
                    >
                        This patient has an account.
                    </p>
                    <AppButton
                        v-else
                        variant="secondary"
                        size="sm"
                        icon="user"
                        @click="openPortal"
                        >Create account</AppButton
                    >
                </PanelSection>
            </div>

            <PatientForm
                :open="editing"
                :patient="patient"
                @close="editing = false"
                @saved="
                    editing = false;
                    reload();
                "
            />

            <AppModal
                :open="portalOpen"
                title="Create portal account"
                size="sm"
                @close="portalOpen = false"
            >
                <TemporaryPassword
                    v-if="credentials"
                    :email="credentials.email"
                    :password="credentials.temporary_password"
                />
                <form v-else id="portal-form" @submit.prevent="createPortal">
                    <FormField
                        label="Patient's email"
                        for="portal-email"
                        :error="portal.errors.value.email"
                    >
                        <input
                            id="portal-email"
                            v-model="portal.fields.email"
                            v-focus
                            type="email"
                            required
                            autocomplete="off"
                            class="field-input"
                        />
                    </FormField>
                </form>
                <template #footer>
                    <AppButton v-if="credentials" @click="portalOpen = false"
                        >Done</AppButton
                    >
                    <template v-else>
                        <AppButton
                            variant="secondary"
                            @click="portalOpen = false"
                            >Cancel</AppButton
                        >
                        <AppButton
                            type="submit"
                            form="portal-form"
                            :loading="portal.processing.value"
                            >Create account</AppButton
                        >
                    </template>
                </template>
            </AppModal>

            <AppModal
                :open="deleting"
                title="Remove this patient?"
                size="sm"
                @close="deleting = false"
            >
                <p class="text-sm text-soft">
                    {{ patient.name }} will no longer appear in the directory.
                </p>
                <template #footer>
                    <AppButton variant="secondary" @click="deleting = false"
                        >Keep patient</AppButton
                    >
                    <AppButton variant="danger" @click="remove"
                        >Remove patient</AppButton
                    >
                </template>
            </AppModal>
        </div>
    </div>
</template>
