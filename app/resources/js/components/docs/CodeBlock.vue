<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import { toast } from '@/composables/useToast';

const props = defineProps<{ language: string; code: string }>();

const label = computed(() => {
    if (!props.language || props.language === 'text') {
        return 'Text';
    }

    return props.language === 'pseudocode'
        ? 'Pseudocode'
        : props.language.toUpperCase();
});

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.code);
        toast.success('Copied.');
    } catch {
        toast.error('Copying is blocked here. Select the text instead.');
    }
}
</script>

<template>
    <figure class="overflow-hidden rounded-xl border border-line bg-canvas">
        <figcaption
            class="flex items-center justify-between gap-2 border-b border-line px-3 py-1.5 text-xs font-medium text-soft"
        >
            {{ label }}
            <button
                type="button"
                class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 hover:bg-well hover:text-ink"
                @click="copy"
            >
                <AppIcon name="copy" class="size-3.5" />Copy
            </button>
        </figcaption>
        <pre
            class="overflow-x-auto p-3 font-mono text-[13px] leading-relaxed text-ink"
        ><code>{{ code }}</code></pre>
    </figure>
</template>
