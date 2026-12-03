<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppIcon from '@/components/base/AppIcon.vue';
import HelpTip from '@/components/base/HelpTip.vue';

defineProps<{
    title: string;
    help?: string;
    subtitle?: string;
    back?: { href: string; label: string };
}>();
</script>

<template>
    <header
        class="band flex min-h-24 flex-wrap items-center justify-between gap-x-6 gap-y-3 py-5 print:min-h-0"
    >
        <Head :title="title" />
        <div class="flex min-w-0 flex-col gap-1">
            <Link
                v-if="back"
                :href="back.href"
                class="no-print -ml-1 inline-flex w-fit items-center gap-1 text-[13px] font-medium text-soft hover:text-brand-700"
            >
                <AppIcon name="chevron-left" class="size-4" />
                {{ back.label }}
            </Link>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl leading-tight font-semibold text-balance">
                    {{ title }}
                </h1>
                <HelpTip v-if="help" :label="title" :text="help" />
            </div>
            <p v-if="subtitle" class="text-sm text-soft">{{ subtitle }}</p>
        </div>
        <div
            v-if="$slots.default"
            class="no-print flex flex-wrap items-center gap-2"
        >
            <slot />
        </div>
    </header>
</template>
