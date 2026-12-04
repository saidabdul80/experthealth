import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export type OptionList =
    | 'assessment_statuses'
    | 'consultation_actions'
    | 'consultation_statuses'
    | 'history_types'
    | 'knowledge_statuses'
    | 'roles'
    | 'rule_categories'
    | 'rule_statuses'
    | 'severities'
    | 'sexes'
    | 'urgencies';

/** Choices that the server defines, for a form or a filter. */
export function useOptions<T extends string = string>(list: OptionList) {
    const page = usePage();

    return computed(
        () => (page.props.options[list] ?? []) as { value: T; label: string }[],
    );
}
