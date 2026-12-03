<script setup lang="ts">
import HelpTip from '@/components/base/HelpTip.vue';

defineProps<{ label: string; help?: string; disabled?: boolean }>();
const model = defineModel<boolean>({ required: true });
</script>

<template>
    <div class="flex items-center gap-3">
        <button
            type="button"
            role="switch"
            :aria-checked="model"
            :aria-label="label"
            :disabled="disabled"
            :class="[
                'relative h-6 w-10 shrink-0 rounded-full transition-colors disabled:opacity-50',
                model ? 'bg-brand-600' : 'bg-line-strong',
            ]"
            @click="model = !model"
        >
            <span
                :class="[
                    'absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow-sm transition-transform',
                    model && 'translate-x-4',
                ]"
            />
        </button>
        <span class="flex items-center gap-1.5 text-sm font-medium">
            {{ label }}
            <HelpTip v-if="help" :label="label" :text="help" />
        </span>
    </div>
</template>
