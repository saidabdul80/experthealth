<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, useId } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';

/**
 * Keeps explanations out of the layout until someone asks for them. Opens on
 * hover, focus or tap. The native popover layer puts it above dialogs.
 */
withDefaults(
    defineProps<{ label?: string; text?: string; inverse?: boolean }>(),
    { label: 'More information', inverse: false },
);

const id = useId();
const trigger = ref<HTMLButtonElement | null>(null);
const panel = ref<HTMLElement | null>(null);
const open = ref(false);
const pinned = ref(false);
const position = ref({ top: '0px', left: '0px' });
let hoverTimer: number | undefined;

function place(): void {
    if (!trigger.value || !panel.value) {
        return;
    }

    const anchor = trigger.value.getBoundingClientRect();
    const size = panel.value.getBoundingClientRect();
    const margin = 8;
    const below = anchor.bottom + margin + size.height <= window.innerHeight;
    const top = below
        ? anchor.bottom + margin
        : Math.max(margin, anchor.top - size.height - margin);
    const left = Math.min(
        Math.max(margin, anchor.left + anchor.width / 2 - size.width / 2),
        window.innerWidth - size.width - margin,
    );

    position.value = { top: `${top}px`, left: `${left}px` };
}

async function show(): Promise<void> {
    window.clearTimeout(hoverTimer);

    if (open.value) {
        return;
    }

    open.value = true;
    panel.value?.showPopover();
    await nextTick();
    place();
    document.addEventListener('pointerdown', onOutside, true);
    document.addEventListener('keydown', onKeydown, true);
    window.addEventListener('scroll', hide, true);
    window.addEventListener('resize', hide);
}

function hide(): void {
    window.clearTimeout(hoverTimer);

    if (!open.value) {
        return;
    }

    open.value = false;
    pinned.value = false;
    panel.value?.hidePopover();
    document.removeEventListener('pointerdown', onOutside, true);
    document.removeEventListener('keydown', onKeydown, true);
    window.removeEventListener('scroll', hide, true);
    window.removeEventListener('resize', hide);
}

function toggle(): void {
    if (pinned.value) {
        hide();

        return;
    }

    pinned.value = true;
    void show();
}

function onHover(event: PointerEvent): void {
    if (event.pointerType === 'mouse') {
        hoverTimer = window.setTimeout(() => void show(), 120);
    }
}

function onLeave(): void {
    window.clearTimeout(hoverTimer);

    if (!pinned.value) {
        hoverTimer = window.setTimeout(hide, 120);
    }
}

function onOutside(event: PointerEvent): void {
    const target = event.target as Node;

    if (!trigger.value?.contains(target) && !panel.value?.contains(target)) {
        hide();
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        hide();
    }
}

onBeforeUnmount(hide);
</script>

<template>
    <span class="no-print inline-flex align-middle">
        <button
            ref="trigger"
            type="button"
            :class="[
                'relative -m-1 rounded-full p-1 transition-colors',
                inverse
                    ? 'text-current hover:text-white aria-expanded:text-white'
                    : 'text-faint hover:text-brand-700 aria-expanded:text-brand-700',
            ]"
            :aria-label="`Help: ${label}`"
            :aria-expanded="open"
            :aria-describedby="open ? id : undefined"
            @click.stop.prevent="toggle"
            @pointerenter="onHover"
            @pointerleave="onLeave"
            @blur="pinned || hide()"
        >
            <AppIcon name="help" class="size-4" />
        </button>
        <span
            :id="id"
            ref="panel"
            popover="manual"
            role="tooltip"
            class="fixed inset-auto m-0 w-max max-w-72 rounded-xl border-0 bg-ink px-3.5 py-2.5 text-left text-[13px] leading-relaxed font-normal text-pretty whitespace-normal text-white shadow-float"
            :style="position"
            @pointerenter="open && show()"
            @pointerleave="onLeave"
        >
            <slot>{{ text }}</slot>
        </span>
    </span>
</template>
