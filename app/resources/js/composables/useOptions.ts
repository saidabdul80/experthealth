import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export type OptionList =
    | 'assessment_statuses'
    | 'consultation_actions'
    | 'consultation_statuses'
    | 'history_types'
    | 'knowledge_statuses'
    | 'permissions'
    | 'roles'
    | 'rule_categories'
    | 'rule_statuses'
    | 'severities'
    | 'sexes'
    | 'urgencies';

export type Option<T extends string = string> = {
    value: T;
    label: string;
    description?: string | null;
    facility_id?: number | null;
    facility_name?: string | null;
    is_system?: boolean;
    permissions?: string[];
    needs_verified_clinician?: boolean;
};

/** Choices that the server defines, for a form or a filter. */
export function useOptions<T extends string = string>(list: OptionList) {
    const page = usePage();

    return computed(() => (page.props.options[list] ?? []) as Option<T>[]);
}
