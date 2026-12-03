import { computed, reactive, ref, watch } from 'vue';
import type { ApiRoute, Paginated } from '@/lib/api';
import { useResource } from '@/composables/useResource';

type Filters = Record<string, string | number | boolean | null>;

/**
 * Paginated list with filters. Typing is debounced and any filter change goes
 * back to the first page.
 */
export function useList<T, F extends Filters>(
    endpoint: ApiRoute,
    initialFilters: F,
) {
    const filters = reactive({ ...initialFilters }) as F;
    const applied = ref<Filters>({ ...initialFilters });
    const page = ref(1);
    let timer: number | undefined;

    const route = computed<ApiRoute>(() => {
        const query = new URLSearchParams();

        for (const [key, value] of Object.entries(applied.value)) {
            if (value !== null && value !== '' && value !== false) {
                query.set(key, value === true ? '1' : String(value));
            }
        }

        if (page.value > 1) {
            query.set('page', String(page.value));
        }

        const suffix = query.toString();

        return {
            url: suffix ? `${endpoint.url}?${suffix}` : endpoint.url,
            method: 'get',
        };
    });

    watch(
        () => ({ ...filters }) as Filters,
        (next) => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => {
                page.value = 1;
                applied.value = next;
            }, 250);
        },
    );

    const { data, loading, error, reload } = useResource<Paginated<T>>(
        () => route.value,
    );

    return {
        filters,
        page,
        loading,
        error,
        reload,
        items: computed(() => data.value?.data ?? []),
        meta: computed(() => data.value?.meta ?? null),
        loaded: computed(() => data.value !== null),
    };
}
