<script setup lang="ts" generic="T extends string">
defineProps<{
    options: { value: T; label: string }[];
    label: string;
    disabled?: boolean;
    size?: 'sm' | 'md';
}>();
const model = defineModel<T | null>({ required: true });
</script>

<template>
    <div
        role="radiogroup"
        :aria-label="label"
        class="inline-flex w-fit rounded-lg bg-well p-0.5"
    >
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            role="radio"
            :aria-checked="model === option.value"
            :disabled="disabled"
            :class="[
                'rounded-md font-medium whitespace-nowrap transition-colors disabled:opacity-60',
                size === 'sm' ? 'px-2 py-1 text-xs' : 'px-3 py-1.5 text-[13px]',
                model === option.value
                    ? 'bg-surface text-ink shadow-xs'
                    : 'text-soft hover:text-ink',
            ]"
            @click="model = option.value"
        >
            {{ option.label }}
        </button>
    </div>
</template>
