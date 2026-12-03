<script setup lang="ts">
import HelpTip from '@/components/base/HelpTip.vue';

defineProps<{
    label: string;
    for?: string;
    help?: string;
    error?: string;
    optional?: boolean;
}>();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <div class="flex items-center gap-1.5">
            <label :for="$props.for" class="text-sm font-medium">{{
                label
            }}</label>
            <HelpTip v-if="help" :label="label" :text="help" />
            <span v-if="optional" class="ml-auto text-xs text-faint"
                >Optional</span
            >
        </div>
        <slot />
        <p
            v-if="error"
            class="flex items-start gap-1.5 text-[13px] text-red-700"
            role="alert"
        >
            {{ error }}
        </p>
    </div>
</template>
