import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function useCurrentUser() {
    const page = usePage();
    const user = computed(() => page.props.auth.user);

    return {
        user,
        isAdmin: computed(() => user.value?.role === 'administrator'),
        isStaff: computed(() => user.value?.role === 'healthcare_staff'),
        isPatient: computed(() => user.value?.role === 'patient'),
        canSignOff: computed(() => user.value?.can_sign_off === true),
    };
}
