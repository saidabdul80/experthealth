<script setup lang="ts">
import { ref } from 'vue';
import HelpTip from '@/components/base/HelpTip.vue';
import { formatNumber } from '@/lib/format';
import type { Datum } from '@/types';

defineProps<{
    title: string;
    data: Datum[];
    help?: string;
    valueLabel: string;
    formatLabel?: (label: string) => string;
}>();

const asTable = ref(false);
</script>

<template>
    <section class="flex flex-col gap-5 panel p-5">
        <header class="flex items-center gap-1.5">
            <h2 class="font-semibold">{{ title }}</h2>
            <HelpTip v-if="help" :label="title" :text="help" />
            <button
                v-if="data.some((item) => item.value > 0)"
                type="button"
                class="no-print ml-auto rounded-lg px-2 py-1 text-[13px] font-medium whitespace-nowrap text-soft hover:bg-canvas hover:text-ink"
                :aria-pressed="asTable"
                @click="asTable = !asTable"
            >
                {{ asTable ? 'Show chart' : 'Show table' }}
            </button>
        </header>

        <p
            v-if="!data.some((item) => item.value > 0)"
            class="py-8 text-center text-sm text-soft"
        >
            No data for this period.
        </p>
        <div v-else-if="asTable" class="max-h-72 overflow-y-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-faint">
                        <th scope="col" class="py-1.5 font-medium">Group</th>
                        <th scope="col" class="py-1.5 text-right font-medium">
                            {{ valueLabel }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="item in data" :key="item.label">
                        <td class="py-1.5">
                            {{
                                formatLabel
                                    ? formatLabel(item.label)
                                    : item.label
                            }}
                        </td>
                        <td class="py-1.5 text-right tabular-nums">
                            {{ formatNumber(item.value) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <slot v-else />
    </section>
</template>
