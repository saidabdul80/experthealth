<script setup lang="ts">
withDefaults(defineProps<{ large?: boolean; inverse?: boolean }>(), {
    large: false,
    inverse: false,
});
</script>

<template>
    <svg
        viewBox="0 0 32 32"
        :class="['shrink-0', large ? 'size-11' : 'size-8']"
        aria-hidden="true"
    >
        <rect
            width="32"
            height="32"
            rx="9"
            :class="inverse ? 'fill-white' : 'fill-brand-600'"
        />
        <path
            d="M6 17h5l2.500-7 4.500 13 2.800-8.500L22 17h4"
            fill="none"
            :class="inverse ? 'stroke-brand-700' : 'stroke-white'"
            stroke-width="2.25"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    </svg>
</template>
