<script setup lang="ts">
import { nextTick, ref, useId, watch } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import HelpTip from '@/components/base/HelpTip.vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        help?: string;
        size?: 'sm' | 'md' | 'lg';
    }>(),
    { size: 'md' },
);

const emit = defineEmits<{ close: [] }>();

const titleId = useId();
const dialog = ref<HTMLDialogElement | null>(null);

watch(
    () => props.open,
    async (open) => {
        await nextTick();

        if (open && !dialog.value?.open) {
            dialog.value?.showModal();
        } else if (!open && dialog.value?.open) {
            dialog.value.close();
        }
    },
    { immediate: true },
);

function onBackdrop(event: MouseEvent): void {
    if (event.target === dialog.value) {
        emit('close');
    }
}

const widths = { sm: 'max-w-md', md: 'max-w-xl', lg: 'max-w-3xl' };
</script>

<template>
    <dialog
        ref="dialog"
        :aria-labelledby="titleId"
        :class="[
            'm-auto w-[calc(100%-2rem)] rounded-2xl bg-surface p-0 text-ink shadow-float',
            widths[size],
        ]"
        @cancel.prevent="emit('close')"
        @mousedown="onBackdrop"
    >
        <div v-if="open" class="flex max-h-[85dvh] flex-col">
            <header
                class="flex items-center gap-2 border-b border-line px-5 py-4"
            >
                <h2 :id="titleId" class="text-base font-semibold">
                    {{ title }}
                </h2>
                <HelpTip v-if="help" :label="title" :text="help" />
                <button
                    type="button"
                    class="ml-auto rounded-lg p-1.5 text-faint hover:bg-canvas hover:text-ink"
                    aria-label="Close"
                    @click="emit('close')"
                >
                    <AppIcon name="x" />
                </button>
            </header>
            <div class="overflow-y-auto px-5 py-5">
                <slot />
            </div>
            <footer
                v-if="$slots.footer"
                class="flex flex-wrap justify-end gap-2 border-t border-line px-5 py-3.5"
            >
                <slot name="footer" />
            </footer>
        </div>
    </dialog>
</template>
