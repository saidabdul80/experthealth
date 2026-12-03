<script setup lang="ts">
import type { Severity } from '@/types';

defineProps<{ severity: Severity }>();

const levels: Record<Severity, number> = { mild: 1, moderate: 2, severe: 3 };
</script>

<template>
    <span class="inline-flex items-center gap-2 whitespace-nowrap">
        <span class="inline-flex items-end gap-0.5" aria-hidden="true">
            <span
                v-for="level in 3"
                :key="level"
                :class="[
                    'w-1 rounded-sm',
                    ['h-1.5', 'h-2.5', 'h-3.5'][level - 1],
                    level <= levels[severity]
                        ? severity === 'severe'
                            ? 'bg-red-600'
                            : 'bg-ink/70'
                        : 'bg-line-strong',
                ]"
            />
        </span>
        <span class="capitalize">{{ severity }}</span>
    </span>
</template>
