<script setup lang="ts">
import AppIcon from '@/components/base/AppIcon.vue';

withDefaults(defineProps<{ placeholder?: string }>(), {
    placeholder: 'Search',
});
const model = defineModel<string>({ required: true });
</script>

<template>
    <label class="relative block w-full sm:max-w-72">
        <span class="sr-only">{{ placeholder }}</span>
        <AppIcon
            name="search"
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-faint"
        />
        <input
            v-model="model"
            type="search"
            :placeholder="placeholder"
            class="field-input pl-9"
        />
    </label>
</template>
