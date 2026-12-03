<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import FormField from '@/components/base/FormField.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import PatientBanner from '@/components/clinical/PatientBanner.vue';
import SymptomPicker from '@/components/clinical/SymptomPicker.vue';
import VitalsFields from '@/components/clinical/VitalsFields.vue';
import { useApiForm } from '@/composables/useApiForm';
import { useResource } from '@/composables/useResource';
import type { Wrapped } from '@/lib/api';
import {
    cleanSymptoms,
    cleanVitals,
    emptyVitals,
    hasVitals,
} from '@/lib/clinical';
import type { SymptomInput } from '@/lib/clinical';
import { referenceData } from '@/routes/api';
import { show as patientApi } from '@/routes/api/patients';
import { store as storeConsultation } from '@/routes/api/patients/consultations';
import { show as consultationShow } from '@/routes/consultations';
import { show as patientShow } from '@/routes/patients';
import type { Consultation, Patient, ReferenceData } from '@/types';

const props = defineProps<{ patientId: number }>();

const { data, error, reload } = useResource<Wrapped<Patient>>(() =>
    patientApi(props.patientId),
);
const reference = useResource<Wrapped<ReferenceData>>(() => referenceData());
const patient = computed(() => data.value?.data ?? null);

const { fields, errors, processing, submit } = useApiForm(() => ({
    chief_complaint: '',
    history: '',
    examination_notes: '',
    symptoms: [] as SymptomInput[],
    vitals: emptyVitals(),
}));

const steps = [
    { key: 'complaint', label: 'Complaint' },
    { key: 'symptoms', label: 'Symptoms' },
    { key: 'vitals', label: 'Vital signs' },
] as const;

const step = ref(0);
const canContinue = computed(() => fields.chief_complaint.trim().length > 0);
const recorded = computed(() => [
    canContinue.value,
    fields.symptoms.length > 0,
    hasVitals(fields.vitals),
]);

function hasErrors(index: number): boolean {
    const keys = Object.keys(errors.value);

    return [
        keys.some((key) =>
            ['chief_complaint', 'history', 'examination_notes'].includes(key),
        ),
        keys.some((key) => key.startsWith('symptoms')),
        keys.some((key) => key.startsWith('vitals')),
    ][index]!;
}

async function save(): Promise<void> {
    const result = await submit<Wrapped<Consultation>>(
        storeConsultation(props.patientId),
        {
            ...fields,
            symptoms: cleanSymptoms(fields.symptoms),
            vitals: hasVitals(fields.vitals)
                ? cleanVitals(fields.vitals)
                : null,
        },
    );

    if (result) {
        router.visit(consultationShow.url(result.data.id));

        return;
    }

    const firstInvalid = steps.findIndex((_, index) => hasErrors(index));

    if (firstInvalid >= 0) {
        step.value = firstInvalid;
    }
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <PatientBanner
            v-if="patient"
            :patient="patient"
            page="New consultation"
            help="Record what you know now. Everything can be changed until the consultation is completed, and safety checks run each time you save."
            :back="{
                href: patientShow.url(patientId),
                label: 'Patient record',
            }"
        />
        <PageHeader
            v-else
            title="New consultation"
            :back="{
                href: patientShow.url(patientId),
                label: 'Patient record',
            }"
        />

        <div v-if="error && !patient" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!patient" class="panel"><SkeletonRows /></div>

        <template v-else>
            <section class="max-w-5xl panel">
                <ol
                    class="grid grid-cols-3 gap-2 border-b border-line p-3"
                    aria-label="Steps"
                >
                    <li v-for="(item, index) in steps" :key="item.key">
                        <button
                            type="button"
                            :disabled="index > 0 && !canContinue"
                            :aria-current="step === index ? 'step' : undefined"
                            :class="[
                                'flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-[15px] transition-colors disabled:text-faint',
                                step === index
                                    ? 'bg-brand-50 font-semibold text-brand-900'
                                    : 'text-soft enabled:hover:bg-canvas enabled:hover:text-ink',
                                hasErrors(index) && 'text-red-700',
                            ]"
                            @click="step = index"
                        >
                            <span
                                :class="[
                                    'hidden size-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold sm:flex',
                                    hasErrors(index)
                                        ? 'bg-red-100 text-red-800'
                                        : step === index || recorded[index]
                                          ? 'bg-brand-600 text-white'
                                          : 'bg-well text-soft',
                                ]"
                                aria-hidden="true"
                            >
                                <AppIcon
                                    v-if="recorded[index] && step !== index"
                                    name="check"
                                    class="size-4"
                                />
                                <template v-else>{{ index + 1 }}</template>
                            </span>
                            {{ item.label }}
                            <span
                                v-if="index === 1 && fields.symptoms.length"
                                class="text-[13px] font-normal text-soft tabular-nums"
                                >{{ fields.symptoms.length }}</span
                            >
                        </button>
                    </li>
                </ol>

                <form class="flex flex-col" @submit.prevent="save">
                    <div class="p-5">
                        <div v-show="step === 0" class="flex flex-col gap-5">
                            <FormField
                                label="Presenting complaint"
                                for="complaint"
                                help="In the patient's own terms where possible. Leave out names and contact details."
                                :error="errors.chief_complaint"
                            >
                                <textarea
                                    id="complaint"
                                    v-model="fields.chief_complaint"
                                    v-focus
                                    rows="3"
                                    maxlength="2000"
                                    class="field-input"
                                />
                            </FormField>
                            <div class="grid gap-5 lg:grid-cols-2">
                                <FormField
                                    label="History"
                                    for="history"
                                    optional
                                    :error="errors.history"
                                >
                                    <textarea
                                        id="history"
                                        v-model="fields.history"
                                        rows="7"
                                        maxlength="5000"
                                        class="field-input"
                                    />
                                </FormField>
                                <FormField
                                    label="Examination"
                                    for="examination"
                                    optional
                                    :error="errors.examination_notes"
                                >
                                    <textarea
                                        id="examination"
                                        v-model="fields.examination_notes"
                                        rows="7"
                                        maxlength="5000"
                                        class="field-input"
                                    />
                                </FormField>
                            </div>
                        </div>

                        <div v-show="step === 1">
                            <SymptomPicker
                                v-if="reference.data.value"
                                v-model="fields.symptoms"
                                :symptoms="reference.data.value.data.symptoms"
                            />
                            <ErrorState
                                v-else-if="reference.error.value"
                                :error="reference.error.value"
                                @retry="reference.reload"
                            />
                            <SkeletonRows v-else :rows="4" />
                        </div>

                        <div v-show="step === 2" class="flex flex-col gap-4">
                            <p class="flex items-center gap-1.5 text-sm">
                                <span class="font-medium">First reading</span>
                                <HelpTip
                                    label="First reading"
                                    text="Leave a measure blank if it was not taken. Blood pressure needs both values."
                                />
                            </p>
                            <VitalsFields
                                :model-value="fields.vitals"
                                :errors="errors"
                                prefix="vitals."
                            />
                        </div>
                    </div>

                    <div
                        class="flex justify-between gap-3 border-t border-line px-5 py-4"
                    >
                        <AppButton
                            v-if="step > 0"
                            variant="secondary"
                            @click="step--"
                            >Back</AppButton
                        >
                        <span v-else />
                        <div class="flex gap-2">
                            <AppButton
                                v-if="step < steps.length - 1"
                                variant="secondary"
                                :disabled="!canContinue"
                                @click="step++"
                                >Next: {{ steps[step + 1]?.label }}</AppButton
                            >
                            <AppButton
                                type="submit"
                                :disabled="!canContinue"
                                :loading="processing"
                                >Start consultation</AppButton
                            >
                        </div>
                    </div>
                </form>
            </section>
        </template>
    </div>
</template>
