<script setup lang="ts">
import { computed, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import VitalsFields from '@/components/clinical/VitalsFields.vue';
import { useApiForm } from '@/composables/useApiForm';
import { toast } from '@/composables/useToast';
import type { Wrapped } from '@/lib/api';
import {
    cleanVitals,
    emptyVitals,
    hasVitals,
    latestReadings,
    vitalReadings,
} from '@/lib/clinical';
import { formatDateTime } from '@/lib/format';
import { store as storeVitals } from '@/routes/api/consultations/vitals';
import type { Consultation } from '@/types';

const props = defineProps<{ consultation: Consultation }>();
const emit = defineEmits<{ updated: [consultation: Consultation] }>();

const open = ref<'record' | 'earlier' | null>(null);
const readings = computed(() => latestReadings(props.consultation.vitals));
const latest = computed(() => props.consultation.vitals[0] ?? null);

const { fields, errors, processing, reset, submit } = useApiForm(() =>
    emptyVitals(),
);

function record(): void {
    reset();
    open.value = 'record';
}

defineExpose({ record });

async function save(): Promise<void> {
    const result = await submit<Wrapped<Consultation>>(
        storeVitals(props.consultation.id),
        cleanVitals(fields),
    );

    if (result) {
        open.value = null;
        emit('updated', result.data);
        toast.success('Vital signs saved and checks updated.');
    }
}
</script>

<template>
    <section
        class="flex flex-col overflow-hidden panel lg:flex-row lg:items-stretch"
        aria-label="Vital signs"
    >
        <header
            class="flex shrink-0 items-center justify-between gap-4 border-b border-line px-5 py-3 lg:w-42 lg:flex-col lg:items-start lg:justify-center lg:gap-0.5 lg:border-r lg:border-b-0"
        >
            <h2 class="flex items-center gap-2 font-semibold">
                Vital signs
                <HelpTip
                    label="Vital signs"
                    text="The latest value of each measure. A time is shown when a value is older than the last reading."
                />
            </h2>
            <button
                v-if="consultation.vitals.length > 1"
                type="button"
                class="text-[13px] font-medium text-brand-700 hover:underline"
                @click="open = 'earlier'"
            >
                All {{ consultation.vitals.length }} readings
            </button>
            <p v-else-if="latest" class="text-[13px] text-faint">
                {{ formatDateTime(latest.recorded_at) }}
            </p>
        </header>

        <dl v-if="readings.length" class="flex flex-1 flex-wrap gap-px bg-line">
            <div
                v-for="reading in readings"
                :key="reading.key"
                class="flex flex-1 basis-28 flex-col gap-0.5 bg-surface px-4 py-3"
            >
                <dt class="text-[13px] whitespace-nowrap text-faint">
                    {{ reading.label }}
                </dt>
                <dd class="whitespace-nowrap">
                    <span class="text-[22px] leading-tight font-semibold">{{
                        reading.value
                    }}</span>
                    <span class="ml-1 text-[13px] text-faint">{{
                        reading.unit
                    }}</span>
                </dd>
                <dd
                    v-if="
                        reading.previous !== null ||
                        reading.recordedAt !== latest?.recorded_at
                    "
                    class="text-[13px] text-soft tabular-nums"
                >
                    <template v-if="reading.previous !== null"
                        >was {{ reading.previous }}</template
                    >
                    <template v-else>{{
                        formatDateTime(reading.recordedAt)
                    }}</template>
                </dd>
            </div>
        </dl>
        <p v-else class="flex flex-1 items-center px-5 py-3 text-sm text-soft">
            None recorded.
        </p>

        <div
            v-if="consultation.permissions.update"
            class="flex items-center border-t border-line px-4 py-3 lg:border-t-0 lg:border-l"
        >
            <AppButton variant="secondary" size="sm" icon="plus" @click="record"
                >Record</AppButton
            >
        </div>

        <AppModal
            :open="open === 'record'"
            title="Record vital signs"
            size="lg"
            help="Each save adds a new reading and keeps earlier ones. Leave a measure blank if you did not take it. Blood pressure needs both values."
            @close="open = null"
        >
            <form id="vitals-form" @submit.prevent="save">
                <VitalsFields :model-value="fields" :errors="errors" />
            </form>
            <template #footer>
                <AppButton variant="secondary" @click="open = null"
                    >Cancel</AppButton
                >
                <AppButton
                    type="submit"
                    form="vitals-form"
                    :loading="processing"
                    :disabled="!hasVitals(fields)"
                    >Save reading</AppButton
                >
            </template>
        </AppModal>

        <AppModal
            :open="open === 'earlier'"
            title="All readings"
            size="lg"
            @close="open = null"
        >
            <ul class="flex flex-col divide-y divide-line">
                <li
                    v-for="item in consultation.vitals"
                    :key="item.id"
                    class="grid gap-x-6 gap-y-1 py-3 first:pt-0 last:pb-0 sm:grid-cols-[8rem_1fr]"
                >
                    <time
                        :datetime="item.recorded_at"
                        class="text-sm text-soft tabular-nums"
                        >{{ formatDateTime(item.recorded_at) }}</time
                    >
                    <p class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
                        <span
                            v-for="reading in vitalReadings(item)"
                            :key="reading.label"
                        >
                            <span class="text-faint">{{ reading.label }}</span>
                            <span class="ml-1.5 font-medium tabular-nums">{{
                                reading.value
                            }}</span>
                            <span class="ml-1 text-[13px] text-faint">{{
                                reading.unit
                            }}</span>
                        </span>
                    </p>
                </li>
            </ul>
        </AppModal>
    </section>
</template>
