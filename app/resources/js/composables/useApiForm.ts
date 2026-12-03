import { reactive, ref } from 'vue';
import type { Ref } from 'vue';
import { api, ApiError } from '@/lib/api';
import type { ApiRoute } from '@/lib/api';
import { toast } from '@/composables/useToast';

/**
 * Reactive fields with server validation messages and a processing flag that
 * also blocks duplicate submissions.
 */
export function useApiForm<T extends Record<string, unknown>>(
    initial: () => T,
) {
    const fields = reactive(initial()) as T;
    const errors: Ref<Record<string, string>> = ref({});
    const processing = ref(false);

    function reset(values: Partial<T> = {}): void {
        Object.assign(fields, initial(), values);
        errors.value = {};
    }

    /** Resolves to null when the request failed and was reported. */
    async function submit<R>(
        route: ApiRoute,
        payload: unknown = fields,
    ): Promise<R | null> {
        if (processing.value) {
            return null;
        }

        processing.value = true;
        errors.value = {};

        try {
            return ((await api<R>(route, payload)) ?? {}) as R;
        } catch (failure) {
            const error = failure as ApiError;
            errors.value = error.fields;

            if (error.status !== 422) {
                toast.error(error.message);
            }

            return null;
        } finally {
            processing.value = false;
        }
    }

    return { fields, errors, processing, reset, submit };
}
