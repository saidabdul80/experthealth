<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import FormField from '@/components/base/FormField.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import { useApiForm } from '@/composables/useApiForm';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { toast } from '@/composables/useToast';
import { updatePassword } from '@/actions/App/Http/Controllers/Api/AuthController';
import { dashboard } from '@/routes';

const { user } = useCurrentUser();
const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    current_password: '',
    password: '',
    password_confirmation: '',
}));

async function save(): Promise<void> {
    const wasRequired = user.value?.password_change_required;

    if (!(await submit(updatePassword()))) {
        return;
    }

    reset();
    toast.success('Password changed.');

    if (wasRequired) {
        router.visit(dashboard.url());
    }
}
</script>

<template>
    <div class="flex max-w-2xl flex-col gap-6">
        <PageHeader title="Account" :subtitle="user?.email" />

        <div
            v-if="user?.password_change_required"
            class="flex items-start gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900"
            role="status"
        >
            <AppIcon name="lock" class="mt-px size-4" />
            Change your temporary password to continue.
        </div>

        <section v-if="user" class="grid gap-5 panel p-5 sm:grid-cols-3">
            <div>
                <p class="eyebrow">Name</p>
                <p class="text-sm font-medium">{{ user.name }}</p>
            </div>
            <div>
                <p class="eyebrow">Role</p>
                <p class="text-sm font-medium">{{ user.role_label }}</p>
            </div>
            <div v-if="user.facility">
                <p class="eyebrow">Facility</p>
                <p class="text-sm font-medium">{{ user.facility.name }}</p>
            </div>
            <div v-if="user.can_sign_off">
                <p class="eyebrow">Permission</p>
                <p class="text-sm font-medium">Clinical sign-off</p>
            </div>
        </section>

        <form class="flex flex-col gap-5 panel p-5" @submit.prevent="save">
            <h2 class="font-semibold">Change password</h2>
            <FormField
                label="Current password"
                for="current"
                :error="errors.current_password"
            >
                <input
                    id="current"
                    v-model="fields.current_password"
                    type="password"
                    autocomplete="current-password"
                    required
                    class="field-input"
                />
            </FormField>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormField
                    label="New password"
                    for="new"
                    help="At least 8 characters. On a live site: at least 12, with upper and lower case letters, a number and a symbol."
                    :error="errors.password"
                >
                    <input
                        id="new"
                        v-model="fields.password"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="field-input"
                    />
                </FormField>
                <FormField label="Repeat new password" for="repeat">
                    <input
                        id="repeat"
                        v-model="fields.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="field-input"
                    />
                </FormField>
            </div>
            <div>
                <AppButton type="submit" :loading="processing">
                    Change password
                </AppButton>
            </div>
        </form>
    </div>
</template>
