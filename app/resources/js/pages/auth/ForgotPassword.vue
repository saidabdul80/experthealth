<script setup lang="ts">
import { ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import FormField from '@/components/base/FormField.vue';
import AuthCard from '@/components/layout/AuthCard.vue';
import { useApiForm } from '@/composables/useApiForm';
import { email as sendLink } from '@/routes/api/password';

const { fields, errors, processing, submit } = useApiForm(() => ({
    email: '',
}));
const sent = ref('');

async function send(): Promise<void> {
    const result = await submit<{ message: string }>(sendLink());

    if (result) {
        sent.value = result.message;
    }
}
</script>

<template>
    <AuthCard
        title="Forgot your password?"
        intro="Enter the email you sign in with. We will send you a link to choose a new password."
    >
        <div
            v-if="sent"
            role="status"
            class="flex gap-3 rounded-xl bg-brand-50 p-4 text-sm leading-relaxed text-brand-900"
        >
            <AppIcon name="check" class="mt-0.5 size-4 shrink-0" />
            <div class="flex flex-col gap-2">
                <p>{{ sent }}</p>
                <p class="text-brand-800/80">
                    No email? Your administrator can also give you a temporary
                    password.
                </p>
            </div>
        </div>
        <form v-else class="flex flex-col gap-5" @submit.prevent="send">
            <FormField label="Email" for="email" :error="errors.email">
                <input
                    id="email"
                    v-model="fields.email"
                    v-focus
                    type="email"
                    autocomplete="username"
                    required
                    class="h-11 field-input text-base"
                    :aria-invalid="!!errors.email"
                />
            </FormField>
            <AppButton type="submit" size="lg" block :loading="processing">
                Send reset link
            </AppButton>
        </form>
    </AuthCard>
</template>
