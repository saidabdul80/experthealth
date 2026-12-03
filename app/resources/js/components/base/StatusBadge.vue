<script setup lang="ts">
import { computed } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import { capitalize } from '@/lib/format';

const props = defineProps<{ status: string; label?: string }>();

const tones: Record<
    string,
    'neutral' | 'brand' | 'amber' | 'red' | 'blue' | 'violet'
> = {
    draft: 'neutral',
    in_progress: 'blue',
    awaiting_review: 'amber',
    completed: 'brand',
    demo: 'violet',
    in_review: 'amber',
    approved: 'blue',
    active: 'brand',
    published: 'brand',
    inactive: 'neutral',
    archived: 'neutral',
    requested: 'amber',
    resulted: 'brand',
    cancelled: 'neutral',
};

const tone = computed(() => tones[props.status] ?? 'neutral');
</script>

<template>
    <AppBadge :tone="tone">{{ label ?? capitalize(status) }}</AppBadge>
</template>
