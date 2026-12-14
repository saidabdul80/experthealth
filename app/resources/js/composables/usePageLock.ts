import { onBeforeUnmount, watch } from 'vue';
import type { Ref } from 'vue';

/**
 * While `active` is on, the page behind `keep` cannot scroll or take focus,
 * as with a modal dialog. `keep` must be a direct child of the body.
 */
export function usePageLock(
    active: Ref<boolean>,
    keep: Ref<HTMLElement | undefined>,
): void {
    let inertElements: HTMLElement[] = [];

    function lock(locked: boolean): void {
        document.documentElement.classList.toggle('overflow-hidden', locked);
        inertElements.forEach((element) => (element.inert = false));
        inertElements = locked
            ? Array.from(document.body.children).filter(
                  (element): element is HTMLElement =>
                      element instanceof HTMLElement &&
                      element !== keep.value &&
                      !element.inert,
              )
            : [];
        inertElements.forEach((element) => (element.inert = true));
    }

    watch(active, lock, { flush: 'post' });
    onBeforeUnmount(() => lock(false));
}
