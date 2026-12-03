<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import HelpTip from '@/components/base/HelpTip.vue';
import { formatNumber } from '@/lib/format';

export type Stat = {
    label: string;
    value: number | string;
    help?: string;
    href?: string;
    attention?: boolean;
};

defineProps<{ stats: Stat[] }>();
</script>

<template>
    <dl
        :class="[
            'grid grid-cols-2 gap-px overflow-hidden panel bg-line',
            stats.length > 4
                ? 'sm:grid-cols-3 xl:grid-cols-5'
                : 'lg:grid-cols-4',
        ]"
    >
        <div
            v-for="stat in stats"
            :key="stat.label"
            class="relative flex flex-col gap-2 bg-surface px-5 py-4 transition-colors has-[a:hover]:bg-canvas"
        >
            <dt class="flex items-center gap-1.5 text-sm text-soft">
                <span
                    v-if="stat.attention"
                    class="size-2 rounded-full bg-amber-500"
                    aria-hidden="true"
                />
                <Link
                    v-if="stat.href"
                    :href="stat.href"
                    class="after:absolute after:inset-0"
                    >{{ stat.label }}</Link
                >
                <template v-else>{{ stat.label }}</template>
                <HelpTip
                    v-if="stat.help"
                    :label="stat.label"
                    :text="stat.help"
                />
            </dt>
            <dd class="text-[32px] leading-none font-semibold">
                {{
                    typeof stat.value === 'number'
                        ? formatNumber(stat.value)
                        : stat.value
                }}
            </dd>
        </div>
    </dl>
</template>
