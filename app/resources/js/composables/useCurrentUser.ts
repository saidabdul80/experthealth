import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function useCurrentUser() {
    const page = usePage();
    const user = computed(() => page.props.auth.user);
    const clinicalPermissions = [
        'patients.manage',
        'consultations.manage',
        'consultations.sign_off',
        'patient_portal.view',
    ];
    const canPermission = (permission: string) =>
        computed(() => {
            if (user.value?.role === 'administrator') {
                return !clinicalPermissions.includes(permission);
            }

            return user.value?.permissions?.includes(permission) === true;
        });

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
