<script setup lang="ts">
import { computed } from 'vue';
import ChartFrame from '@/components/charts/ChartFrame.vue';
import { formatNumber } from '@/lib/format';
import type { Datum } from '@/types';

const props = defineProps<{
    title: string;
    data: Datum[];
    help?: string;
    valueLabel: string;
    /** Shows only the first rows. The table view always lists everything. */
    limit?: number;
}>();

const shown = computed(() =>
    props.limit ? props.data.slice(0, props.limit) : props.data,
);

const highest = computed(() =>
    Math.max(...props.data.map((item) => item.value), 1),
);
const total = computed(() =>
    props.data.reduce((sum, item) => sum + item.value, 0),
);
</script>

<template>
    <ChartFrame
        :title="title"
        :data="data"
        :help="help"
        :value-label="valueLabel"
    >
        <ul class="flex flex-col gap-3">
            <li
                v-for="item in shown"
                :key="item.label"
                class="group relative flex flex-col gap-1 rounded outline-none"
                tabindex="0"
                :aria-label="`${item.label}: ${item.value} ${valueLabel}`"
            >
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="min-w-0 truncate">{{ item.label }}</span>
                    <span class="shrink-0 font-medium tabular-nums">
                        <span
                            class="mr-1.5 hidden font-normal text-faint group-hover:inline group-focus-visible:inline"
                            >{{
                                Math.round((item.value / (total || 1)) * 100)
                            }}% of total</span
                        >{{ formatNumber(item.value) }}</span
                    >
                </div>
                <div class="h-2 rounded-r bg-well">
                    <div
                        :class="[
                            item.value > 0 && 'min-w-0.5',
                            'h-full rounded-r bg-chart group-focus-visible:outline-2 group-focus-visible:outline-offset-2 group-focus-visible:outline-brand-500',
                        ]"
                        :style="{ width: `${(item.value / highest) * 100}%` }"
                    />
                </div>
            </li>
        </ul>
        <p
            v-if="shown.length < data.length"
            class="mt-auto text-[13px] text-faint"
        >
            {{ data.length - shown.length }} more in the table
        </p>
    </ChartFrame>
</template>
