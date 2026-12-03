<script setup lang="ts">
import { computed } from 'vue';
import { initials } from '@/lib/format';

const props = withDefaults(
    defineProps<{ name: string; size?: 'md' | 'lg' }>(),
    { size: 'md' },
);

/** Muted hues that stay clear of the red and amber used for urgency. */
const hues = [
    'bg-brand-100 text-brand-800',
    'bg-sky-100 text-sky-900',
    'bg-indigo-100 text-indigo-900',
    'bg-fuchsia-100 text-fuchsia-900',
    'bg-stone-200 text-stone-800',
] as const;

/** The same name always gets the same hue, which helps scanning a list. */
const hue = computed(() => {
    const total = [...props.name].reduce(
        (sum, letter) => sum + letter.charCodeAt(0),
        0,
    );

    return hues[total % hues.length];
});
</script>

<template>
    <span
        aria-hidden="true"
        :class="[
            'flex shrink-0 items-center justify-center font-semibold',
            size === 'lg'
                ? 'size-12 rounded-2xl text-base'
                : 'size-9 rounded-xl text-xs',
            hue,
        ]"
    >
        {{ initials(name) }}
    </span>
</template>
