<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import BrandMark from '@/components/base/BrandMark.vue';
import ToastHost from '@/components/base/ToastHost.vue';
import { login } from '@/routes';

defineProps<{ title: string; intro: string }>();

const page = usePage();
</script>

<template>
    <div
        class="flex min-h-page items-center justify-center bg-canvas px-6 py-12"
    >
        <Head :title="title" />
        <main class="flex w-full max-w-md flex-col gap-8">
            <Link
                :href="login.url()"
                class="flex items-center gap-3 self-start rounded-lg"
            >
                <BrandMark large />
                <span class="text-xl font-semibold">{{ page.props.name }}</span>
            </Link>
            <section class="flex flex-col gap-6 panel p-6 sm:p-8">
                <div class="flex flex-col gap-2">
                    <h1 class="text-2xl font-semibold">{{ title }}</h1>
                    <p class="text-soft">{{ intro }}</p>
                </div>
                <slot />
            </section>
            <Link
                :href="login.url()"
                class="self-start rounded-lg text-sm font-medium text-brand-700 underline decoration-brand-200 underline-offset-4"
                >Back to sign in</Link
            >
        </main>
        <ToastHost />
    </div>
</template>
