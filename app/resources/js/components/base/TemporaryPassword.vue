<script setup lang="ts">
import AppButton from '@/components/base/AppButton.vue';
import { toast } from '@/composables/useToast';

const props = defineProps<{ email: string; password: string }>();

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.password);
        toast.success('Password copied.');
    } catch {
        toast.error('Copying is blocked here. Select the password instead.');
    }
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <p class="text-sm text-pretty text-soft">
            Share this password in person. It is shown once and must be changed
            at first sign-in.
        </p>
        <dl class="rounded-xl bg-canvas p-4 text-sm">
            <dt class="eyebrow">Email</dt>
            <dd class="mb-2 break-all">{{ email }}</dd>
            <dt class="eyebrow">Temporary password</dt>
            <dd class="flex items-center justify-between gap-3">
                <code class="text-base break-all select-all">{{
                    password
                }}</code>
                <AppButton
                    variant="secondary"
                    size="sm"
                    icon="copy"
                    @click="copy"
                    >Copy</AppButton
                >
            </dd>
        </dl>
    </div>
</template>
