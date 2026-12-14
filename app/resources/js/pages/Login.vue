<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import BrandMark from '@/components/base/BrandMark.vue';
import FormField from '@/components/base/FormField.vue';
import ToastHost from '@/components/base/ToastHost.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useApiForm } from '@/composables/useApiForm';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { dashboard } from '@/routes';
import { login } from '@/routes/api';
import { index as docsIndex } from '@/routes/docs';
import { request as forgotPassword } from '@/routes/password';

const page = usePage();
const assistant = useAssistant();
const { user } = useCurrentUser();

const passwordReset = ref(false);

onMounted(() => {
    if (user.value?.active) {
        router.visit(dashboard.url());
    }

    passwordReset.value =
        new URLSearchParams(window.location.search).get('status') ===
        'password-reset';
});

const { fields, errors, processing, submit } = useApiForm(() => ({
    email: '',
    password: '',
}));

async function signIn(): Promise<void> {
    if (await submit(login())) {
        router.visit(dashboard.url());
    }
}

/** The order a consultation really follows. */
const steps = computed(() => [
    { title: 'Safety checks', text: 'Run first, on every save' },
    { title: 'Clinical rules', text: 'Show the evidence behind each match' },
    { title: assistant.value.short_name, text: 'Suggests what to consider' },
    { title: 'Clinician', text: 'Makes and signs the decision' },
]);
</script>

<template>
    <div class="grid min-h-page bg-surface lg:grid-cols-[1fr_1.1fr]">
        <Head title="Sign in" />

        <main class="flex items-center justify-center px-6 py-12">
            <div class="flex w-full max-w-sm flex-col gap-10">
                <div class="flex items-center gap-3">
                    <BrandMark large />
                    <span class="text-xl font-semibold">{{
                        page.props.name
                    }}</span>
                </div>

                <div class="flex flex-col gap-2">
                    <h1 class="text-3xl font-semibold">Sign in</h1>
                    <p class="text-soft">
                        Use the account your administrator or clinic gave you.
                    </p>
                </div>

                <p
                    v-if="passwordReset"
                    role="status"
                    class="rounded-xl bg-brand-50 p-4 text-sm leading-relaxed text-brand-900"
                >
                    Your password has been changed. Sign in with your new
                    password.
                </p>

                <form class="flex flex-col gap-5" @submit.prevent="signIn">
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
                    <FormField
                        label="Password"
                        for="password"
                        help="New accounts start with a temporary password. You will be asked to change it after signing in."
                        :error="errors.password"
                    >
                        <input
                            id="password"
                            v-model="fields.password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="h-11 field-input text-base"
                        />
                    </FormField>
                    <Link
                        :href="forgotPassword.url()"
                        class="-mt-2 self-end rounded-lg text-sm font-medium text-brand-700 underline decoration-brand-200 underline-offset-4"
                        >Forgot password?</Link
                    >
                    <AppButton
                        type="submit"
                        size="lg"
                        block
                        :loading="processing"
                    >
                        Sign in
                    </AppButton>
                </form>

                <Link
                    :href="docsIndex.url()"
                    class="self-start rounded-lg text-sm font-medium text-brand-700 underline decoration-brand-200 underline-offset-4"
                    >User guide and system help</Link
                >

                <p class="text-sm text-faint">
                    Academic prototype with synthetic data. Not a medical
                    device.
                </p>
            </div>
        </main>

        <aside
            class="relative m-3 hidden overflow-hidden rounded-3xl bg-brand-950 text-white lg:flex lg:flex-col lg:justify-center lg:px-14 xl:px-20"
        >
            <svg
                class="absolute inset-x-0 bottom-0 h-64 w-full text-brand-700"
                viewBox="0 0 800 260"
                fill="none"
                aria-hidden="true"
                preserveAspectRatio="xMidYMid slice"
            >
                <path
                    class="animate-trace"
                    pathLength="1"
                    stroke-dasharray="1"
                    d="M0 160h230l14-22 16 22h40l14 14 26-120 30 168 22-62h52l22-34 26 34h94l14-22 16 22h184"
                    stroke="currentColor"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
            <div class="relative -mt-24 flex max-w-lg flex-col gap-12">
                <p
                    class="text-4xl leading-tight font-semibold text-balance xl:text-5xl xl:leading-[1.1]"
                >
                    Decision support for clinics in {{ page.props.setting }}
                </p>
                <ol class="flex flex-col">
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="relative flex gap-5 pb-7 last:pb-0"
                    >
                        <span
                            v-if="index < steps.length - 1"
                            class="absolute top-9 bottom-0 left-[17px] w-px bg-brand-400/40"
                            aria-hidden="true"
                        />
                        <span
                            :class="[
                                'flex size-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                index === steps.length - 1
                                    ? 'bg-white text-brand-900'
                                    : 'border border-brand-400/60 text-brand-100',
                            ]"
                            aria-hidden="true"
                            >{{ index + 1 }}</span
                        >
                        <div class="flex flex-col pt-1">
                            <p class="text-lg leading-snug font-semibold">
                                {{ step.title }}
                            </p>
                            <p class="text-brand-100/80">{{ step.text }}</p>
                        </div>
                    </li>
                </ol>
            </div>
        </aside>

        <ToastHost />
    </div>
</template>
