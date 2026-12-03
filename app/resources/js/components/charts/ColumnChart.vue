<script setup lang="ts">
import { computed, ref } from 'vue';
import ChartFrame from '@/components/charts/ChartFrame.vue';
import { formatNumber } from '@/lib/format';
import type { Datum } from '@/types';

const props = defineProps<{
    title: string;
    data: Datum[];
    help?: string;
    valueLabel: string;
    formatLabel: (label: string) => string;
}>();

const active = ref<number | null>(null);

/** Rounds the top of the scale up to a value that divides evenly in four. */
const scaleMax = computed(() => {
    const highest = Math.max(...props.data.map((item) => item.value), 1);
    const power = 10 ** Math.floor(Math.log10(highest));
    const step = [1, 2, 4, 8, 10, 20].find(
        (candidate) => candidate * power >= highest,
    );

    return Math.max((step ?? 10) * power, 4);
});

const ticks = computed(() =>
    [1, 0.5, 0].map((share) => scaleMax.value * share),
);

/** At most six labels so they never collide. */
const labelEvery = computed(() => Math.ceil(props.data.length / 6));
</script>

<template>
    <ChartFrame
        :title="title"
        :data="data"
        :help="help"
        :value-label="valueLabel"
        :format-label="formatLabel"
    >
        <div
            class="grid flex-1 grid-cols-[auto_1fr] grid-rows-[1fr_auto] gap-x-2"
        >
            <div
                class="flex min-h-56 flex-col justify-between text-right text-[13px] text-faint tabular-nums"
                aria-hidden="true"
            >
                <span
                    v-for="tick in ticks"
                    :key="tick"
                    class="-my-2 leading-4"
                    >{{ formatNumber(tick) }}</span
                >
            </div>
            <div class="relative min-h-56">
                <div
                    v-for="tick in ticks"
                    :key="tick"
                    class="absolute inset-x-0 border-t border-line"
                    :style="{ bottom: `${(tick / scaleMax) * 100}%` }"
                />
                <ul class="absolute inset-0 flex" @pointerleave="active = null">
                    <li
                        v-for="(item, index) in data"
                        :key="item.label"
                        class="group relative flex h-full flex-1 items-end justify-center px-[1px] outline-none"
                        tabindex="0"
                        :aria-label="`${formatLabel(item.label)}: ${item.value} ${valueLabel}`"
                        @pointerenter="active = index"
                        @focus="active = index"
                        @blur="active = null"
                    >
                        <div
                            :class="[
                                'w-full max-w-6 rounded-t bg-chart transition-opacity group-focus-visible:outline-2 group-focus-visible:outline-offset-2 group-focus-visible:outline-brand-500',
                                active !== null &&
                                    active !== index &&
                                    'opacity-45',
                            ]"
                            :style="{
                                height: `${(item.value / scaleMax) * 100}%`,
                            }"
                        />
                        <div
                            v-if="active === index"
                            :class="[
                                'pointer-events-none absolute z-10 rounded-lg bg-ink px-2.5 py-1.5 text-xs whitespace-nowrap text-white shadow-float',
                                index < data.length / 3
                                    ? 'left-0'
                                    : index > (data.length * 2) / 3
                                      ? 'right-0'
                                      : 'left-1/2 -translate-x-1/2',
                            ]"
                            :style="{
                                bottom: `calc(${Math.min((item.value / scaleMax) * 100, 78)}% + 6px)`,
                            }"
                        >
                            <span class="font-semibold tabular-nums">{{
                                formatNumber(item.value)
                            }}</span>
                            <span class="text-white/70">
                                {{ formatLabel(item.label) }}</span
                            >
                        </div>
                    </li>
                </ul>
            </div>
            <span />
            <div class="relative mt-1.5 flex text-[13px] text-faint">
                <span
                    v-for="(item, index) in data"
                    :key="item.label"
                    class="flex-1 text-center whitespace-nowrap"
                    ><span
                        v-if="index % labelEvery === 0"
                        class="inline-block w-0"
                        ><span class="inline-block -translate-x-1/2">{{
                            formatLabel(item.label)
                        }}</span></span
                    ></span
                >
            </div>
        </div>
    </ChartFrame>
</template>
