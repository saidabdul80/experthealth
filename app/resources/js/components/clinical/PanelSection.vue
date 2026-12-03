<script setup lang="ts">
import HelpTip from '@/components/base/HelpTip.vue';

withDefaults(
    defineProps<{
        title: string;
        help?: string;
        count?: number;
        provisional?: boolean;
    }>(),
    { count: undefined, provisional: false },
);
</script>

<template>
    <section :class="provisional ? 'provisional' : 'panel'">
        <header class="flex min-h-13 items-center gap-2 px-5 pt-3">
            <slot name="icon" />
            <h2 class="font-semibold">{{ title }}</h2>
            <span
                v-if="count !== undefined"
                class="min-w-5 rounded-full bg-well px-1.5 text-center text-xs leading-5 font-medium text-soft tabular-nums"
                >{{ count }}</span
            >
            <HelpTip v-if="help" :label="title" :text="help" />
            <div class="-mr-2 ml-auto flex gap-1">
                <slot name="actions" />
            </div>
        </header>
        <div class="px-5 pt-1 pb-5"><slot /></div>
    </section>
</template>
