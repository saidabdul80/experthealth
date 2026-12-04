<script setup lang="ts">
import { computed, ref, useTemplateRef } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import FormField from '@/components/base/FormField.vue';
import InvestigationsPanel from '@/components/clinical/InvestigationsPanel.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import SeverityMeter from '@/components/clinical/SeverityMeter.vue';
import VisitsPanel from '@/components/clinical/VisitsPanel.vue';
import SymptomPicker from '@/components/clinical/SymptomPicker.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useApiForm } from '@/composables/useApiForm';
import { toast } from '@/composables/useToast';
import type { Wrapped } from '@/lib/api';
import { cleanSymptoms } from '@/lib/clinical';
import type { SymptomInput } from '@/lib/clinical';
import { formatDuration } from '@/lib/format';
import { update as updateConsultation } from '@/routes/api/consultations';
import { update as updateSymptoms } from '@/routes/api/consultations/symptoms';
import type { Consultation, ReferenceData } from '@/types';

const assistant = useAssistant();

const props = defineProps<{
    consultation: Consultation;
    reference: ReferenceData | null;
}>();
const emit = defineEmits<{ updated: [consultation: Consultation] }>();

const editable = computed(() => props.consultation.permissions.update);
const open = ref<'notes' | 'symptoms' | null>(null);

const present = computed(() =>
    props.consultation.symptoms.filter((item) => item.presence === 'present'),
);
const absent = computed(() =>
    props.consultation.symptoms.filter((item) => item.presence === 'absent'),
);

const histories = computed(
    () => props.consultation.patient.medical_histories ?? [],
);

const notes = useApiForm(() => ({
    chief_complaint: props.consultation.chief_complaint,
    history: props.consultation.history ?? '',
    examination_notes: props.consultation.examination_notes ?? '',
}));

const symptomForm = useApiForm(() => ({ symptoms: [] as SymptomInput[] }));

function edit(section: 'notes' | 'symptoms'): void {
    if (section === 'notes') {
        notes.reset();
    } else {
        symptomForm.reset({
            symptoms: props.consultation.symptoms.map((item) => ({
                symptom_id: item.symptom_id,
                presence: item.presence,
                duration_days: item.duration_days,
                severity: item.severity,
                notes: item.notes,
            })),
        });
    }

    open.value = section;
}

const investigations = useTemplateRef('investigations');

defineExpose({
    edit,
    addInvestigation: () => investigations.value?.add(),
});

function done(result: Wrapped<Consultation> | null, message: string): void {
    if (result === null) {
        return;
    }

    open.value = null;
    emit('updated', result.data);
    toast.success(message);
}

async function saveNotes(): Promise<void> {
    done(
        await notes.submit<Wrapped<Consultation>>(
            updateConsultation(props.consultation.id),
        ),
        'Notes saved.',
    );
}

async function saveSymptoms(): Promise<void> {
    done(
        await symptomForm.submit<Wrapped<Consultation>>(
            updateSymptoms(props.consultation.id),
            { symptoms: cleanSymptoms(symptomForm.fields.symptoms) },
        ),
        'Symptoms saved and checks updated.',
    );

    const [problem] = Object.values(symptomForm.errors.value);

    if (problem) {
        toast.error(problem);
    }
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <PanelSection
            title="Complaint"
            :help="`Recorded by staff. These notes are part of what the ${assistant.short_name} reads after screening for identifying details.`"
        >
            <template v-if="editable" #actions>
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="edit"
                    @click="edit('notes')"
                    >Edit</AppButton
                >
            </template>
            <div class="flex flex-col gap-3 text-sm leading-relaxed">
                <p class="break-words whitespace-pre-line">
                    {{ consultation.chief_complaint }}
                </p>
                <div v-if="consultation.history">
                    <p class="eyebrow">History</p>
                    <p class="break-words whitespace-pre-line">
                        {{ consultation.history }}
                    </p>
                </div>
                <div v-if="consultation.examination_notes">
                    <p class="eyebrow">Examination</p>
                    <p class="break-words whitespace-pre-line">
                        {{ consultation.examination_notes }}
                    </p>
                </div>
            </div>
        </PanelSection>

        <PanelSection title="Symptoms" :count="consultation.symptoms.length">
            <template v-if="editable" #actions>
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="edit"
                    :disabled="!reference"
                    @click="edit('symptoms')"
                    >Edit</AppButton
                >
            </template>
            <p
                v-if="consultation.symptoms.length === 0"
                class="text-sm text-soft"
            >
                None recorded.
            </p>
            <div v-else class="flex flex-col gap-3">
                <ul
                    v-if="present.length"
                    class="-mt-1 flex flex-col divide-y divide-line"
                >
                    <li
                        v-for="item in present"
                        :key="item.id"
                        class="flex flex-col py-2 text-sm leading-snug first:pt-1 last:pb-0"
                    >
                        <span class="font-medium">{{ item.name }}</span>
                        <span
                            v-if="item.duration_days !== null || item.severity"
                            class="flex flex-wrap gap-x-3 text-[13px] text-soft"
                        >
                            <SeverityMeter
                                v-if="item.severity"
                                :severity="item.severity"
                            />
                            <span v-if="item.duration_days !== null">{{
                                formatDuration(item.duration_days)
                            }}</span>
                        </span>
                        <span v-if="item.notes" class="text-[13px] text-soft">{{
                            item.notes
                        }}</span>
                    </li>
                </ul>
                <div
                    v-if="absent.length"
                    class="rounded-xl bg-canvas px-3 py-2 text-sm"
                >
                    <p class="eyebrow">Absent</p>
                    <p>{{ absent.map((item) => item.name).join(', ') }}</p>
                </div>
            </div>
        </PanelSection>

        <InvestigationsPanel
            ref="investigations"
            :consultation="consultation"
            :reference="reference"
            @updated="emit('updated', $event)"
        />

        <PanelSection title="Background">
            <p v-if="histories.length === 0" class="text-sm text-soft">
                No history on file.
            </p>
            <ul v-else class="flex flex-col gap-2">
                <li
                    v-for="item in histories"
                    :key="item.id"
                    class="flex items-start justify-between gap-3 text-sm"
                >
                    <span class="min-w-0 break-words">{{
                        item.description
                    }}</span>
                    <AppBadge
                        :tone="item.type === 'allergy' ? 'red' : 'neutral'"
                        class="capitalize"
                        >{{ item.type }}</AppBadge
                    >
                </li>
            </ul>
        </PanelSection>

        <VisitsPanel
            :patient-id="consultation.patient.id"
            :current-id="consultation.id"
        />

        <AppModal
            :open="open === 'notes'"
            title="Edit notes"
            help="Leave names, phone numbers and other identifying details out of these notes."
            @close="open = null"
        >
            <form
                id="notes-form"
                class="flex flex-col gap-4"
                @submit.prevent="saveNotes"
            >
                <FormField
                    label="Presenting complaint"
                    for="edit-complaint"
                    :error="notes.errors.value.chief_complaint"
                >
                    <textarea
                        id="edit-complaint"
                        v-model="notes.fields.chief_complaint"
                        rows="3"
                        maxlength="2000"
                        required
                        class="field-input"
                    />
                </FormField>
                <FormField
                    label="History"
                    for="edit-history"
                    optional
                    :error="notes.errors.value.history"
                >
                    <textarea
                        id="edit-history"
                        v-model="notes.fields.history"
                        rows="4"
                        maxlength="5000"
                        class="field-input"
                    />
                </FormField>
                <FormField
                    label="Examination"
                    for="edit-exam"
                    optional
                    :error="notes.errors.value.examination_notes"
                >
                    <textarea
                        id="edit-exam"
                        v-model="notes.fields.examination_notes"
                        rows="4"
                        maxlength="5000"
                        class="field-input"
                    />
                </FormField>
            </form>
            <template #footer>
                <AppButton variant="secondary" @click="open = null"
                    >Cancel</AppButton
                >
                <AppButton
                    type="submit"
                    form="notes-form"
                    :loading="notes.processing.value"
                    >Save notes</AppButton
                >
            </template>
        </AppModal>

        <AppModal
            :open="open === 'symptoms'"
            title="Symptoms"
            size="lg"
            @close="open = null"
        >
            <SymptomPicker
                v-model="symptomForm.fields.symptoms"
                :symptoms="reference?.symptoms ?? []"
            />
            <template #footer>
                <AppButton variant="secondary" @click="open = null"
                    >Cancel</AppButton
                >
                <AppButton
                    :loading="symptomForm.processing.value"
                    @click="saveSymptoms"
                    >Save symptoms</AppButton
                >
            </template>
        </AppModal>
    </div>
</template>
