import { computed, onBeforeUnmount, ref } from 'vue';

const FRAMES_TO_CATCH_UP = 24;

/**
 * Reveals text at an even pace although it arrives a sentence at a time. Shows
 * it at once for people who prefer less motion.
 */
export function useTypewriter() {
    const text = ref('');
    const length = ref(0);
    const shown = computed(() => text.value.slice(0, length.value));
    let frame = 0;
    let waiting: (() => void)[] = [];

    function settle(): void {
        frame = 0;
        waiting.forEach((resolve) => resolve());
        waiting = [];
    }

    function step(): void {
        const left = text.value.length - length.value;

        if (left <= 0) {
            settle();

            return;
        }

        length.value += Math.max(1, Math.ceil(left / FRAMES_TO_CATCH_UP));
        frame = requestAnimationFrame(step);
    }

    function push(value: string): void {
        text.value += value;

        if (
            window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
            document.hidden
        ) {
            length.value = text.value.length;
        }

        frame ||= requestAnimationFrame(step);
    }

    function clear(): void {
        cancelAnimationFrame(frame);
        text.value = '';
        length.value = 0;
        settle();
    }

    /** Resolves once everything received so far is on screen. */
    function caughtUp(): Promise<void> {
        if (frame === 0 || document.hidden) {
            return Promise.resolve();
        }

        return new Promise((resolve) => waiting.push(resolve));
    }

    onBeforeUnmount(clear);

    return { shown, push, clear, caughtUp };
}
