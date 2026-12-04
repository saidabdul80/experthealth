import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Name and limits of the assistant, from the server's configuration. */
export function useAssistant() {
    const page = usePage();

    return computed(() => page.props.assistant);
}
