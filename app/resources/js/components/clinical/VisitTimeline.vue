<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/components/base/AppIcon.vue';
import { formatDate } from '@/lib/format';

export type TimelineItem = {
    id: number;
    href: string;
    date: string;
    title: string;
    subtitle?: string | null;
    open?: boolean;
};

withDefaults(defineProps<{ items: TimelineItem[]; interactive?: boolean }>(), {
    interactive: true,
});
</script>

<template>
    <ol class="flex flex-col py-2">
        <li v-for="(item, index) in items" :key="item.id">
            <component
                :is="interactive ? Link : 'div'"
                :href="interactive ? item.href : undefined"
                class="group relative grid grid-cols-[auto_1fr_auto] items-center gap-x-4 px-5 py-3 transition-colors hover:bg-canvas sm:grid-cols-[6.5rem_auto_1fr_auto]"
            >
                <time
                    :datetime="item.date"
                    class="hidden text-right text-[13px] text-soft tabular-nums sm:block"
                    >{{ formatDate(item.date) }}</time
                >
                <span
                    class="relative flex w-3 items-center justify-center self-stretch"
                    aria-hidden="true"
                >
                    <span
                        :class="[
                            'absolute left-1/2 w-px -translate-x-1/2 bg-line-strong',
                            index === 0 ? 'top-1/2' : '-top-3',
                            index === items.length - 1
                                ? 'bottom-1/2'
                                : '-bottom-3',
                        ]"
                    />
                    <span
                        :class="[
                            'relative size-3 rounded-full border-2 border-brand-600',
                            item.open ? 'bg-surface' : 'bg-brand-600',
                        ]"
                    />
                </span>
                <div class="flex min-w-0 flex-col gap-1">
                    <p class="font-medium">{{ item.title }}</p>
                    <p
                        v-if="item.subtitle || $slots.badges"
                        class="flex flex-wrap items-center gap-2 text-sm text-soft"
                    >
                        <span class="text-faint sm:hidden">{{
                            formatDate(item.date)
                        }}</span>
                        {{ item.subtitle }}
                        <slot name="badges" :item="item" />
                    </p>
                </div>
                <AppIcon
                    name="chevron-right"
                    class="size-4 text-faint transition-transform group-hover:translate-x-0.5"
                />
            </component>
        </li>
    </ol>
</template>
