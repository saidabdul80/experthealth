<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import AppButton from '@/components/base/AppButton.vue';
import FormField from '@/components/base/FormField.vue';
import AuthCard from '@/components/layout/AuthCard.vue';
import { useApiForm } from '@/composables/useApiForm';
import { login } from '@/routes';
import { request } from '@/routes/password';
import { store as resetPassword } from '@/routes/api/password';

const props = defineProps<{ token: string; email: string }>();

const { fields, errors, processing, submit } = useApiForm(() => ({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
}));

async function save(): Promise<void> {
    if (await submit(resetPassword())) {
        router.visit(login.url({ query: { status: 'password-reset' } }));
    }
}
</script>

<template>
    <AuthCard
        title="Choose a new password"
        intro="After saving, sign in with your new password. You will be signed out on other devices."
    >
        <form class="flex flex-col gap-5" @submit.prevent="save">
            <FormField label="Email" for="email" :error="errors.email">
                <input
                    id="email"
                    v-model="fields.email"
                    type="email"
                    autocomplete="username"
                    required
                    class="h-11 field-input text-base"
                    :aria-invalid="!!errors.email"
                />
            </FormField>
            <FormField
                label="New password"
                for="password"
                help="At least 8 characters. On a live site: at least 12, with upper and lower case letters, a number and a symbol."
                :error="errors.password"
            >
                <input
                    id="password"
                    v-model="fields.password"
                    v-focus
                    type="password"
                    autocomplete="new-password"
                    required
                    class="h-11 field-input text-base"
                    :aria-invalid="!!errors.password"
                />
            </FormField>
            <FormField label="Repeat new password" for="password-confirmation">
                <input
                    id="password-confirmation"
                    v-model="fields.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="h-11 field-input text-base"
                />
            </FormField>
            <AppButton type="submit" size="lg" block :loading="processing">
                Save new password
            </AppButton>
            <p v-if="errors.email" class="text-sm text-soft">
                Need a new link?
                <a
                    :href="request.url()"
                    class="font-medium text-brand-700 underline decoration-brand-200 underline-offset-4"
                    >Ask for another one</a
                >.
            </p>
        </form>
    </AuthCard>
</template>
