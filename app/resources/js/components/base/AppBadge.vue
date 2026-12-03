<script setup lang="ts">
withDefaults(
    defineProps<{
        tone?: 'neutral' | 'brand' | 'amber' | 'red' | 'blue' | 'violet';
    }>(),
    { tone: 'neutral' },
);

const tones = {
    neutral: 'bg-well text-soft',
    brand: 'bg-brand-100 text-brand-800',
    amber: 'bg-amber-100 text-amber-900',
    red: 'bg-red-100 text-red-800',
    blue: 'bg-sky-100 text-sky-900',
    violet: 'bg-violet-100 text-violet-900',
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[13px] leading-5 font-medium whitespace-nowrap',
            tones[tone],
        ]"
    >
        <slot />
    </span>
</template>
