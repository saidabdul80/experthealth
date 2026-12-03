<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import { dismissToast, toasts } from '@/composables/useToast';

const host = ref<HTMLElement | null>(null);

// Re-opening the popover moves it above any dialog opened since.
watch(
    () => toasts.value.length,
    async (count) => {
        await nextTick();

        if (!host.value) {
            return;
        }

        if (host.value.matches(':popover-open')) {
            host.value.hidePopover();
        }

        if (count > 0) {
            host.value.showPopover();
        }
    },
);
</script>

<template>
    <div
        ref="host"
        popover="manual"
        aria-live="polite"
        class="no-print fixed inset-auto right-4 bottom-4 m-0 w-[min(24rem,calc(100vw-2rem))] border-0 bg-transparent p-0"
    >
        <div class="flex flex-col gap-2">
            <div
                v-for="item in toasts"
                :key="item.id"
                :class="[
                    'flex animate-rise items-start gap-3 rounded-xl px-4 py-3 text-sm text-white shadow-float',
                    item.kind === 'error' ? 'bg-red-800' : 'bg-ink',
                ]"
                :role="item.kind === 'error' ? 'alert' : 'status'"
            >
                <AppIcon
                    :name="item.kind === 'error' ? 'alert' : 'check'"
                    class="mt-px size-4"
                />
                <p class="flex-1 text-pretty">{{ item.message }}</p>
                <button
                    type="button"
                    class="rounded p-0.5 opacity-70 hover:opacity-100"
                    aria-label="Dismiss"
                    @click="dismissToast(item.id)"
                >
                    <AppIcon name="x" class="size-4" />
                </button>
            </div>
        </div>
    </div>
</template>
