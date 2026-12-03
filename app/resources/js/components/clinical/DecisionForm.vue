<script setup lang="ts">
import { computed } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import FormField from '@/components/base/FormField.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { useApiForm } from '@/composables/useApiForm';
import type { Wrapped } from '@/lib/api';
import { store as storeAmendment } from '@/routes/api/consultations/amendments';
import { store as storeDiagnosis } from '@/routes/api/consultations/clinical-diagnoses';
import type { Consultation, ReferenceData, ReviewDecision } from '@/types';

const props = defineProps<{
    consultation: Consultation;
    reference: ReferenceData | null;
    amending: boolean;
}>();
const emit = defineEmits<{ saved: [consultation: Consultation]; cancel: [] }>();

const current = props.consultation.diagnosis;

/** Only a finished assessment can be accepted, edited or rejected. */
const assessment = computed(() =>
    props.consultation.latest_assessment?.status === 'completed'
        ? props.consultation.latest_assessment
        : null,
);

const { fields, errors, processing, submit } = useApiForm(() => ({
    review_decision: (current?.review_decision ?? 'manual') as ReviewDecision,
    disease_id: current?.disease_id ?? null,
    diagnosis_text: current?.diagnosis_text ?? '',
    ai_assessment_id: current?.ai_assessment_id ?? assessment.value?.id ?? null,
    reasoning: current?.reasoning ?? '',
    management_plan: current?.management_plan ?? '',
    referral: current?.referral ?? '',
    approved_advice: current?.approved_advice ?? '',
    amendment_reason: '',
}));

const decisions = computed(() => {
    const manual = { value: 'manual' as const, label: 'Own decision' };

    return assessment.value || current?.ai_assessment_id
        ? [
              { value: 'accepted' as const, label: 'Agree' },
              { value: 'edited' as const, label: 'Adjust' },
              { value: 'rejected' as const, label: 'Reject' },
              manual,
          ]
        : [manual];
});

const suggestions = computed(
    () => assessment.value?.output?.differential_diagnoses ?? [],
);

function diseaseNamed(name: string): number | null {
    const normalized = name.trim().toLowerCase();

    return (
        props.reference?.diseases.find(
            (disease) => disease.name.toLowerCase() === normalized,
        )?.id ?? null
    );
}

function applySuggestion(condition: string): void {
    fields.diagnosis_text = condition;
    fields.disease_id = diseaseNamed(condition);

    if (fields.review_decision === 'manual') {
        fields.review_decision = 'accepted';
    }
}

function onDiseaseChange(): void {
    const disease = props.reference?.diseases.find(
        (item) => item.id === fields.disease_id,
    );

    if (disease && fields.diagnosis_text.trim() === '') {
        fields.diagnosis_text = disease.name;
    }
}

async function save(): Promise<void> {
    const result = await submit<Wrapped<Consultation>>(
        props.amending
            ? storeAmendment(props.consultation.id)
            : storeDiagnosis(props.consultation.id),
        {
            ...fields,
            ai_assessment_id:
                fields.review_decision === 'manual'
                    ? null
                    : fields.ai_assessment_id,
        },
    );

    if (result) {
        emit('saved', result.data);
    }
}
</script>

<template>
    <form class="flex flex-col gap-5 panel p-5" @submit.prevent="save">
        <h2 class="font-semibold">
            {{ amending ? 'Amend the decision' : 'Clinical decision' }}
        </h2>

        <FormField
            v-if="amending"
            label="Reason for the amendment"
            for="amendment-reason"
            help="The earlier decision is kept. The patient stops seeing this consultation until you release it again."
            :error="errors.amendment_reason"
        >
            <textarea
                id="amendment-reason"
                v-model="fields.amendment_reason"
                rows="2"
                maxlength="500"
                required
                class="field-input"
            />
        </FormField>

        <FormField
            label="Your view of the suggestion"
            help="This records how you used the suggestion. It is reported in totals only. Choose own decision if you did not rely on it."
            :error="errors.review_decision ?? errors.ai_assessment_id"
        >
            <div class="overflow-x-auto">
                <SegmentedControl
                    v-model="fields.review_decision"
                    label="Your view of the suggestion"
                    :options="decisions"
                />
            </div>
        </FormField>

        <div
            v-if="
                suggestions.length &&
                !amending &&
                fields.review_decision !== 'rejected'
            "
            class="flex flex-col gap-2"
        >
            <p class="eyebrow">Start from a suggestion</p>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="item in suggestions"
                    :key="item.condition"
                    type="button"
                    :aria-pressed="fields.diagnosis_text === item.condition"
                    :class="[
                        'rounded-lg border px-3 py-1.5 text-[13px] transition-colors',
                        fields.diagnosis_text === item.condition
                            ? 'border-brand-600 bg-brand-50 text-brand-800'
                            : 'border-line hover:border-brand-400',
                    ]"
                    @click="applySuggestion(item.condition)"
                >
                    {{ item.condition }}
                </button>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <FormField
                label="Diagnosis"
                for="diagnosis"
                help="Your wording. This is what appears on the summary and, once released, to the patient."
                :error="errors.diagnosis_text"
            >
                <input
                    id="diagnosis"
                    v-model="fields.diagnosis_text"
                    maxlength="255"
                    required
                    class="field-input"
                />
            </FormField>
            <FormField
                label="Catalogue condition"
                for="disease"
                optional
                help="Used for reporting. Leave empty if none fits."
                :error="errors.disease_id"
            >
                <select
                    id="disease"
                    v-model="fields.disease_id"
                    class="field-input"
                    @change="onDiseaseChange"
                >
                    <option :value="null">None</option>
                    <option
                        v-for="disease in reference?.diseases ?? []"
                        :key="disease.id"
                        :value="disease.id"
                    >
                        {{ disease.name }}
                    </option>
                </select>
            </FormField>
        </div>

        <FormField
            label="Reasoning"
            for="reasoning"
            optional
            help="Kept in the clinical record. Never shown to the patient."
            :error="errors.reasoning"
        >
            <textarea
                id="reasoning"
                v-model="fields.reasoning"
                rows="3"
                maxlength="5000"
                class="field-input"
            />
        </FormField>
        <FormField
            label="Management plan"
            for="plan"
            optional
            help="Kept in the clinical record. Follow national guidance and check every dose yourself."
            :error="errors.management_plan"
        >
            <textarea
                id="plan"
                v-model="fields.management_plan"
                rows="3"
                maxlength="5000"
                class="field-input"
            />
        </FormField>
        <FormField
            label="Referral"
            for="referral"
            optional
            help="Shown to the patient once released."
            :error="errors.referral"
        >
            <input
                id="referral"
                v-model="fields.referral"
                maxlength="2000"
                class="field-input"
            />
        </FormField>
        <FormField
            label="Advice for the patient"
            for="advice"
            optional
            help="Plain language. Required before the consultation can be released to the patient."
            :error="errors.approved_advice"
        >
            <textarea
                id="advice"
                v-model="fields.approved_advice"
                rows="4"
                maxlength="5000"
                class="field-input"
            />
        </FormField>

        <div class="flex justify-end gap-2">
            <AppButton
                v-if="amending"
                variant="secondary"
                @click="emit('cancel')"
                >Cancel</AppButton
            >
            <AppButton type="submit" :loading="processing">{{
                amending ? 'Save amendment' : 'Save decision'
            }}</AppButton>
        </div>
    </form>
</template>
