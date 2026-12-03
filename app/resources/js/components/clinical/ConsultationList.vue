<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/components/base/AppIcon.vue';
import AvatarMark from '@/components/base/AvatarMark.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import UrgencyBadge from '@/components/base/UrgencyBadge.vue';
import { formatWhen } from '@/lib/format';
import { show as consultationShow } from '@/routes/consultations';
import type { ConsultationSummary } from '@/types';

defineProps<{ consultations: ConsultationSummary[] }>();

function isElevated(item: ConsultationSummary): boolean {
    return (
        item.status !== 'completed' &&
        (item.urgency === 'emergency_review' ||
            item.urgency === 'prompt_review')
    );
}

/** A coloured edge marks open urgent cases. The badge carries the wording. */
function edge(item: ConsultationSummary): string {
    if (!isElevated(item)) {
        return 'before:bg-transparent';
    }

    return item.urgency === 'emergency_review'
        ? 'before:bg-red-600'
        : 'before:bg-amber-500';
}
</script>

<template>
    <ul class="@container divide-y divide-line">
        <li v-for="item in consultations" :key="item.id">
            <Link
                :href="consultationShow.url(item.id)"
                :class="[
                    'group relative flex items-start gap-4 px-5 py-3.5 transition-colors before:absolute before:inset-y-0 before:left-0 before:w-1 hover:bg-canvas @2xl:items-center',
                    edge(item),
                ]"
            >
                <AvatarMark v-if="item.patient" :name="item.patient.name" />
                <div
                    class="flex min-w-0 flex-1 flex-col gap-2 @2xl:flex-row @2xl:items-center @2xl:gap-5"
                >
                    <div class="flex min-w-0 flex-1 flex-col">
                        <p
                            v-if="item.patient"
                            class="flex flex-wrap items-baseline gap-x-2.5"
                        >
                            <span class="font-medium">{{
                                item.patient.name
                            }}</span>
                            <span class="mono-id text-[13px] text-faint">{{
                                item.patient.patient_number
                            }}</span>
                        </p>
                        <p class="truncate text-sm text-soft">
                            {{ item.diagnosis ?? item.chief_complaint }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <UrgencyBadge
                            v-if="item.urgency && isElevated(item)"
                            :urgency="item.urgency"
                        />
                        <StatusBadge
                            :status="item.status"
                            :label="item.status_label"
                        />
                        <span
                            class="text-[13px] text-faint @2xl:w-28 @2xl:text-right"
                            >{{ formatWhen(item.created_at) }}</span
                        >
                    </div>
                </div>
                <AppIcon
                    name="chevron-right"
                    class="mt-2 size-4 text-faint transition-transform group-hover:translate-x-0.5 @2xl:mt-0"
                />
            </Link>
        </li>
    </ul>
</template>
