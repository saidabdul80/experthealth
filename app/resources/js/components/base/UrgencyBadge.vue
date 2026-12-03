<script setup lang="ts">
import AppBadge from '@/components/base/AppBadge.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import type { Urgency } from '@/types';

defineProps<{ urgency: Urgency }>();

const labels: Record<Urgency, string> = {
    emergency_review: 'Emergency review',
    prompt_review: 'Prompt review',
    routine_review: 'Routine review',
    undetermined: 'Urgency undetermined',
};

const tones = {
    emergency_review: 'red',
    prompt_review: 'amber',
    routine_review: 'brand',
    undetermined: 'neutral',
} as const;
</script>

<template>
    <AppBadge :tone="tones[urgency]">
        <AppIcon
            v-if="urgency === 'emergency_review' || urgency === 'prompt_review'"
            name="alert"
            class="size-3.5"
        />
        {{ labels[urgency] }}
    </AppBadge>
</template>
