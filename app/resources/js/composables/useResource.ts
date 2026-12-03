import { ref, shallowRef, watch } from 'vue';
import { api, ApiError } from '@/lib/api';
import type { ApiRoute } from '@/lib/api';

/**
 * Loads a GET endpoint and reloads when its URL changes. The previous result
 * stays visible while a newer one loads, and late answers are ignored.
 */
export function useResource<T>(route: () => ApiRoute) {
    const data = shallowRef<T | null>(null);
    const loading = ref(true);
    const error = ref<ApiError | null>(null);
    let latest = 0;

    async function reload(): Promise<void> {
        // Records are only ever loaded by the signed-in browser.
        if (import.meta.env.SSR) {
            return;
        }

        const request = ++latest;
        loading.value = true;

        try {
            const result = await api<T>(route());

            if (request === latest) {
                data.value = result;
                error.value = null;
            }
        } catch (failure) {
            if (request === latest) {
                error.value = failure as ApiError;
            }
        } finally {
            if (request === latest) {
                loading.value = false;
            }
        }
    }

    watch(
        () => route().url,
        () => void reload(),
        { immediate: true },
    );

    return { data, loading, error, reload };
}
