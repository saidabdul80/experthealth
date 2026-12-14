import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function useCurrentUser() {
    const page = usePage();
    const user = computed(() => page.props.auth.user);
    /** The server sends what this person can really do. */
    const canPermission = (permission: string) =>
        computed(() => user.value?.permissions?.includes(permission) === true);

    return {
        user,
        isAdmin: computed(() => user.value?.role === 'administrator'),
        isFacilityAdmin: computed(
            () => user.value?.role === 'facility_administrator',
        ),
        isStaff: canPermission('patients.manage'),
        isPatient: computed(() => user.value?.role === 'patient'),
        canSignOff: computed(
            () =>
                user.value?.can_sign_off === true &&
                canPermission('consultations.sign_off').value,
        ),
        canPermission,
    };
}
