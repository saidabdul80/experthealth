<script setup lang="ts">
import { formatFullDateTime } from '@/lib/format';
import type { Diagnosis } from '@/types';

defineProps<{ diagnosis: Diagnosis }>();
</script>

<template>
    <dl class="flex flex-col gap-4 text-sm leading-relaxed">
        <div>
            <dt class="eyebrow">Diagnosis</dt>
            <dd class="text-base font-semibold">
                {{ diagnosis.diagnosis_text }}
            </dd>
        </div>
        <div v-if="diagnosis.amendment_reason">
            <dt class="eyebrow">Reason for amendment</dt>
            <dd class="whitespace-pre-line">
                {{ diagnosis.amendment_reason }}
            </dd>
        </div>
        <div v-if="diagnosis.reasoning">
            <dt class="eyebrow">Reasoning</dt>
            <dd class="whitespace-pre-line">{{ diagnosis.reasoning }}</dd>
        </div>
        <div v-if="diagnosis.management_plan">
            <dt class="eyebrow">Management plan</dt>
            <dd class="whitespace-pre-line">{{ diagnosis.management_plan }}</dd>
        </div>
        <div v-if="diagnosis.referral">
            <dt class="eyebrow">Referral</dt>
            <dd class="whitespace-pre-line">{{ diagnosis.referral }}</dd>
        </div>
        <div v-if="diagnosis.approved_advice">
            <dt class="eyebrow">Advice for the patient</dt>
            <dd class="whitespace-pre-line">{{ diagnosis.approved_advice }}</dd>
        </div>
        <div>
            <dt class="eyebrow">Signed off</dt>
            <dd>
                {{ diagnosis.reviewed_by }},
                {{ formatFullDateTime(diagnosis.reviewed_at) }}
                <span class="text-faint"
                    >({{ diagnosis.review_decision_label }})</span
                >
            </dd>
        </div>
    </dl>
</template>
