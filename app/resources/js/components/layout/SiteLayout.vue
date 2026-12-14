<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import ToastHost from '@/components/base/ToastHost.vue';

const page = usePage();
const paused = ref(false);
/** Enough copies to fill a wide screen; the track holds two identical halves. */
const copies = 4;
</script>

<template>
    <div
        class="no-print group fixed inset-x-0 top-0 z-50 flex h-(--banner) items-center border-b border-white/10 bg-brand-950 text-xs font-medium tracking-wide text-brand-100"
    >
        <p class="sr-only">{{ page.props.tagline }}</p>
        <div class="flex min-w-0 flex-1 overflow-hidden motion-reduce:hidden">
            <div
                :class="[
                    'flex w-max animate-marquee group-hover:[animation-play-state:paused]',
                    paused && '[animation-play-state:paused]',
                ]"
                aria-hidden="true"
            >
                <span
                    v-for="half in 2"
                    :key="half"
                    class="flex shrink-0 items-center"
                >
                    <span
                        v-for="copy in copies"
                        :key="copy"
                        class="flex items-center gap-10 pr-10 whitespace-nowrap"
                    >
                        {{ page.props.tagline }}
                        <span class="size-1 rounded-full bg-brand-400" />
                    </span>
                </span>
            </div>
        </div>
        <p
            class="hidden min-w-0 flex-1 truncate px-4 text-center motion-reduce:block"
            aria-hidden="true"
        >
            {{ page.props.tagline }}
        </p>
        <button
            type="button"
            class="flex h-full w-8 shrink-0 items-center justify-center border-l border-white/10 text-brand-200 transition-colors hover:bg-white/10 hover:text-white motion-reduce:hidden"
            :aria-label="paused ? 'Play moving text' : 'Pause moving text'"
            :aria-pressed="paused"
            @click="paused = !paused"
        >
            <AppIcon :name="paused ? 'play' : 'pause'" class="size-3.5" />
        </button>
    </div>
    <slot />
    <ToastHost />
</template>
