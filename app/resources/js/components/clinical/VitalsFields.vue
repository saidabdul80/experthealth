<script setup lang="ts">
import { VITAL_FIELDS } from '@/lib/clinical';
import type { VitalsInput } from '@/lib/clinical';

defineProps<{ errors: Record<string, string>; prefix?: string }>();
const model = defineModel<VitalsInput>({ required: true });
</script>

<template>
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <label
            v-for="field in VITAL_FIELDS"
            :key="field.key"
            class="flex flex-col gap-1"
        >
            <span class="text-[13px] font-medium">{{ field.label }}</span>
            <span class="relative">
                <input
                    v-model.number="model[field.key]"
                    type="number"
                    inputmode="decimal"
                    :step="field.step"
                    :min="field.min"
                    :max="field.max"
                    :aria-invalid="!!errors[`${prefix ?? ''}${field.key}`]"
                    class="field-input pr-14 tabular-nums"
                />
                <span
                    class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-xs text-faint"
                    >{{ field.unit }}</span
                >
            </span>
            <span
                v-if="errors[`${prefix ?? ''}${field.key}`]"
                class="text-xs text-red-700"
                role="alert"
                >{{ errors[`${prefix ?? ''}${field.key}`] }}</span
            >
        </label>
    </div>
</template>
