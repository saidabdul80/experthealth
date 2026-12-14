<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import RolePicker from '@/components/admin/RolePicker.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import FormField from '@/components/base/FormField.vue';
import TemporaryPassword from '@/components/base/TemporaryPassword.vue';
import ToggleSwitch from '@/components/base/ToggleSwitch.vue';
import { useApiForm } from '@/composables/useApiForm';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useOptions } from '@/composables/useOptions';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import type { Wrapped } from '@/lib/api';
import {
    store as storeUser,
    update as updateUser,
} from '@/routes/api/admin/users';
import { reset as resetPasswordRoute } from '@/routes/api/admin/users/password';
import type { Facility, User } from '@/types';

const props = defineProps<{
    open: boolean;
    user: User | null;
    facilities: Facility[];
}>();
const emit = defineEmits<{ close: []; saved: [] }>();

type Saved = Wrapped<User> & { temporary_password?: string };

const { user: current, isAdmin } = useCurrentUser();
const allRoles = useOptions('roles');
/** The super administrator comes last, so it is never picked by accident. */
const roles = computed(() => [
    ...allRoles.value.filter((role) => role.value !== 'administrator'),
    ...allRoles.value.filter((role) => role.value === 'administrator'),
]);
const permissions = useOptions('permissions');
const credentials = ref<{
    email: string;
    password: string;
    title: string;
} | null>(null);
const resetting = ref(false);

const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    name: '',
    email: '',
    role: '',
    facility_id: null as number | null,
    can_sign_off: false,
    active: true,
}));

const isSelf = computed(() => props.user?.id === current.value?.id);
const selectedRole = computed(() =>
    roles.value.find((role) => role.value === fields.role),
);
const needsFacility = computed(() => fields.role !== 'administrator');
/** Only roles that can sign off or review make the clinician check matter. */
const usesSignOff = computed(() =>
    permissions.value.some(
        (permission) =>
            permission.needs_verified_clinician &&
            selectedRole.value?.permissions?.includes(permission.value),
    ),
);
const facilityChoices = computed(() =>
    selectedRole.value?.facility_id
        ? props.facilities.filter(
              (facility) => facility.id === selectedRole.value?.facility_id,
          )
        : props.facilities,
);

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        credentials.value = null;
        const user = props.user;
        reset(
            user
                ? {
                      name: user.name,
                      email: user.email,
                      role: user.role,
                      facility_id: user.facility_id,
                      can_sign_off: user.can_sign_off,
                      active: user.active,
                  }
                : {
                      facility_id: isAdmin.value
                          ? null
                          : (current.value?.facility_id ?? null),
                  },
        );
    },
);

watch(
    () => fields.role,
    () => {
        if (!needsFacility.value) {
            fields.facility_id = null;
        } else if (selectedRole.value?.facility_id) {
            fields.facility_id = selectedRole.value.facility_id;
        }
    },
);

async function save(): Promise<void> {
    const result = await submit<Saved>(
        props.user ? updateUser(props.user.id) : storeUser(),
        { ...fields, can_sign_off: usesSignOff.value && fields.can_sign_off },
    );

    if (!result) {
        return;
    }

    emit('saved');

    if (result.temporary_password) {
        credentials.value = {
            email: result.data.email,
            password: result.temporary_password,
            title: `${result.data.name} can now sign in`,
        };
    } else {
        toast.success('Changes saved.');
        emit('close');
    }
}

async function resetPassword(): Promise<void> {
    const user = props.user;

    if (
        !user ||
        !window.confirm(
            `Give ${user.name} a new temporary password? Their current password stops working and they are signed out.`,
        )
    ) {
        return;
    }

    resetting.value = true;

    try {
        const result = await api<Saved>(resetPasswordRoute(user.id));
        emit('saved');
        credentials.value = {
            email: result.data.email,
            password: result.temporary_password ?? '',
            title: `New password for ${user.name}`,
        };
    } catch (failure) {
        const error = failure as ApiError;
        toast.error(Object.values(error.fields)[0] ?? error.message);
    } finally {
        resetting.value = false;
    }
}
</script>

<template>
    <AppModal
        :open="open"
        :title="
            credentials?.title ?? (user ? `Edit ${user.name}` : 'Add a user')
        "
        size="lg"
        @close="emit('close')"
    >
        <TemporaryPassword
            v-if="credentials"
            :email="credentials.email"
            :password="credentials.password"
        />
        <form
            v-else
            id="user-form"
            class="flex flex-col gap-7"
            @submit.prevent="save"
        >
            <fieldset class="flex flex-col gap-4">
                <legend class="mb-3 font-semibold">Who is this?</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        label="Full name"
                        for="user-name"
                        :error="errors.name"
                    >
                        <input
                            id="user-name"
                            v-model="fields.name"
                            v-focus
                            maxlength="120"
                            required
                            autocomplete="off"
                            class="field-input"
                        />
                    </FormField>
                    <FormField
                        label="Email"
                        for="user-email"
                        help="They sign in with this address, and password reset links go here."
                        :error="errors.email"
                    >
                        <input
                            id="user-email"
                            v-model="fields.email"
                            type="email"
                            required
                            autocomplete="off"
                            class="field-input"
                        />
                    </FormField>
                </div>
            </fieldset>

            <fieldset class="flex flex-col gap-3">
                <legend class="mb-1 font-semibold">What do they do?</legend>
                <p class="text-sm text-soft">
                    The role decides which pages and actions they can use.
                    <template v-if="isSelf"
                        >You cannot change your own role.</template
                    >
                </p>
                <p v-if="errors.role" class="text-sm text-red-700" role="alert">
                    {{ errors.role }}
                </p>
                <RolePicker
                    v-model="fields.role"
                    name="user-role"
                    :roles="roles"
                    :disabled="isSelf"
                />
            </fieldset>

            <FormField
                v-if="needsFacility"
                label="Where do they work?"
                for="user-facility"
                :help="
                    selectedRole?.facility_id
                        ? `The ${selectedRole.label} role exists only at this facility.`
                        : 'They will only see patients and records from this facility.'
                "
                :error="errors.facility_id"
            >
                <select
                    id="user-facility"
                    v-model="fields.facility_id"
                    required
                    :disabled="!isAdmin"
                    class="field-input"
                >
                    <option :value="null" disabled>Choose a facility</option>
                    <option
                        v-for="facility in facilityChoices"
                        :key="facility.id"
                        :value="facility.id"
                    >
                        {{ facility.name }}
                    </option>
                </select>
            </FormField>

            <section
                v-if="usesSignOff"
                class="flex flex-col gap-2 rounded-xl border border-line bg-canvas p-4"
            >
                <ToggleSwitch
                    v-model="fields.can_sign_off"
                    label="Verified clinician"
                />
                <p class="text-sm leading-relaxed text-soft">
                    The {{ selectedRole?.label }} role can complete and release
                    visits or approve clinical content, but only for verified
                    clinicians. Turn this on after checking their clinical
                    qualification. Without it they can still record visits.
                </p>
            </section>

            <section
                v-if="user && !isSelf"
                class="flex flex-col gap-4 border-t border-line pt-5"
            >
                <h3 class="font-semibold">Account</h3>
                <ToggleSwitch
                    v-model="fields.active"
                    label="Account active"
                    help="Turn off when someone leaves. Their name stays on the records they wrote. You can turn it back on later."
                />
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="max-w-md text-sm text-soft">
                        Forgotten password? Give them a temporary one. They
                        choose their own when they next sign in.
                    </p>
                    <AppButton
                        variant="secondary"
                        size="sm"
                        icon="lock"
                        :loading="resetting"
                        @click="resetPassword"
                        >Reset password</AppButton
                    >
                </div>
            </section>
        </form>
        <template #footer>
            <AppButton v-if="credentials" @click="emit('close')"
                >Done</AppButton
            >
            <template v-else>
                <AppButton variant="secondary" @click="emit('close')"
                    >Cancel</AppButton
                >
                <AppButton
                    type="submit"
                    form="user-form"
                    :loading="processing"
                    >{{ user ? 'Save changes' : 'Add user' }}</AppButton
                >
            </template>
        </template>
    </AppModal>
</template>
