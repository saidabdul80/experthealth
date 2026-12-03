<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import UrgencyBadge from '@/components/base/UrgencyBadge.vue';
import { capitalize, formatWhen } from '@/lib/format';
import { show as consultationShow } from '@/routes/consultations';
import type { ConsultationSummary } from '@/types';

const props = defineProps<{ consultation: ConsultationSummary }>();

const emergency = computed(
    () => props.consultation.urgency === 'emergency_review',
);

const person = computed(() => {
    const patient = props.consultation.patient;

    if (!patient) {
        return '';
    }

    return [
        patient.age < 2 ? 'Under 2 yrs' : `${patient.age} yrs`,
        capitalize(patient.sex),
    ].join(', ');
});
</script>

<template>
    <Link
        :href="consultationShow.url(consultation.id)"
        :class="[
            'group relative flex flex-col gap-3 overflow-hidden panel py-4 pr-5 pl-6 transition-shadow before:absolute before:inset-y-0 before:left-0 before:w-1.5 hover:shadow-float',
            emergency ? 'before:bg-red-600' : 'before:bg-amber-500',
        ]"
    >
        <div class="flex items-center justify-between gap-3">
            <UrgencyBadge
                v-if="consultation.urgency"
                :urgency="consultation.urgency"
            />
            <span class="text-[13px] text-faint">{{
                formatWhen(consultation.created_at)
            }}</span>
        </div>
        <div class="flex flex-col gap-0.5">
            <p class="text-lg leading-snug font-semibold">
                {{ consultation.patient?.name }}
            </p>
            <p class="line-clamp-2 text-sm text-pretty text-soft">
                {{ consultation.chief_complaint }}
            </p>
        </div>
        <div
            class="mt-auto flex flex-wrap items-center gap-x-3 text-[13px] text-faint"
        >
            <span class="mono-id">{{
                consultation.patient?.patient_number
            }}</span>
            <span>{{ person }}</span>
            <AppIcon
                name="arrow-right"
                class="ml-auto size-4 text-brand-700 transition-transform group-hover:translate-x-0.5"
            />
        </div>
    </Link>
</template>
