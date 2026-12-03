<script setup lang="ts">
import AppIcon from '@/components/base/AppIcon.vue';
import type { IconName } from '@/components/base/AppIcon.vue';

defineProps<{ icon: IconName; title: string; text?: string }>();
</script>

<template>
    <div class="flex flex-col items-center gap-3 px-6 py-12 text-center">
        <span
            class="flex size-12 items-center justify-center rounded-2xl bg-well text-brand-700"
        >
            <AppIcon :name="icon" />
        </span>
        <div class="flex flex-col gap-1">
            <p class="font-medium">{{ title }}</p>
            <p v-if="text" class="max-w-sm text-sm text-pretty text-soft">
                {{ text }}
            </p>
        </div>
        <slot />
    </div>
</template>
