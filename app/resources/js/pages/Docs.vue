<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import BrandMark from '@/components/base/BrandMark.vue';
import GuideAssistant from '@/components/docs/GuideAssistant.vue';
import { dashboard, login } from '@/routes';

type Section = {
    id: string;
    title: string;
    audience: string;
    summary: string;
    paragraphs: string[];
    steps: string[];
};

const props = defineProps<{
    sections: Section[];
    questions: string[];
    chatAvailable: boolean;
    messageLimit: number;
}>();

const page = usePage();
const search = ref('');
const visibleSections = computed(() => {
    const terms = search.value.toLocaleLowerCase().trim().split(/\s+/);

    return props.sections.filter((section) => {
        const text = [
            section.title,
            section.audience,
            section.summary,
            ...section.paragraphs,
            ...section.steps,
        ]
            .join(' ')
            .toLocaleLowerCase();

        return terms.every((term) => text.includes(term));
    });
});

async function openSection(id: string): Promise<void> {
    search.value = '';
    await nextTick();
    document.getElementById(id)?.scrollIntoView({ block: 'start' });
}
</script>

<template>
    <div class="min-h-page">
        <Head title="User guide">
            <meta
                name="description"
                content="Learn how to use ExpertHealth. A public guide to accounts, patients, consultations, clinical content and the patient portal, with AI help for system questions."
            />
        </Head>
        <a
            href="#guide-content"
            class="sr-only z-50 rounded-lg bg-ink px-4 py-2 text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >Skip to user guide</a
        >

        <header
            class="sticky top-(--banner) z-30 border-b border-line bg-surface"
        >
            <div
                class="mx-auto flex h-18 max-w-[1480px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
            >
                <Link
                    :href="page.props.auth.user ? dashboard.url() : login.url()"
                    class="flex items-center gap-3 rounded-lg"
                >
                    <BrandMark />
                    <span class="text-lg font-semibold">{{
                        page.props.name
                    }}</span>
                    <span
                        class="hidden border-l border-line pl-3 text-sm text-soft sm:block"
                        >User guide</span
                    >
                </Link>
                <AppButton
                    variant="secondary"
                    :href="page.props.auth.user ? dashboard.url() : login.url()"
                >
                    {{ page.props.auth.user ? 'Open dashboard' : 'Sign in' }}
                </AppButton>
            </div>
        </header>

        <main class="mx-auto max-w-[1480px] px-4 pb-14 sm:px-6 lg:px-8">
            <section
                class="flex flex-col gap-5 border-b border-line py-10 sm:py-14"
            >
                <!-- <p
                    class="flex items-center gap-2 text-sm font-medium text-brand-700"
                >
                    <AppIcon name="book" class="size-4" /> Public user guide
                </p> -->
                <h1
                    class="max-w-3xl text-4xl leading-tight font-semibold tracking-tight text-brand-950 sm:text-5xl"
                >
                    Know your way around ExpertHealth.
                </h1>
                <p class="max-w-2xl text-lg leading-relaxed text-soft">
                    From your first sign-in to a released visit. Find the steps
                    for your role, or ask the guide assistant for a little help.
                </p>
                <div
                    class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-soft"
                >
                    <span class="flex items-center gap-1.5"
                        ><AppIcon name="users" class="size-4" /> For staff,
                        administrators and patients</span
                    >
                    <a
                        href="#guide-assistant"
                        class="font-medium text-brand-700 underline decoration-brand-200 underline-offset-4"
                        >Ask the guide assistant</a
                    >
                </div>
            </section>

            <div
                class="grid items-start gap-8 pt-8 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[12rem_minmax(0,1fr)_23rem] xl:gap-9"
            >
                <nav
                    aria-label="Guide topics"
                    class="sticky top-[calc(var(--banner)+6.5rem)] hidden max-h-[calc(100dvh-8rem-var(--banner))] overflow-y-auto pb-4 xl:block"
                >
                    <p class="mb-3 px-3 text-sm font-semibold text-brand-950">
                        In this guide
                    </p>
                    <a
                        v-for="section in sections"
                        :key="section.id"
                        :href="`#${section.id}`"
                        class="block rounded-lg px-3 py-2 text-sm leading-snug text-soft transition-colors hover:bg-brand-50 hover:text-brand-800"
                        @click.prevent="openSection(section.id)"
                        >{{ section.title }}</a
                    >
                    <div
                        class="mt-6 border-t border-line px-3 pt-4 text-sm leading-relaxed text-faint"
                    >
                        Academic prototype.<br />Use synthetic data only.
                    </div>
                </nav>

                <div
                    id="guide-content"
                    class="min-w-0 scroll-mt-[calc(var(--banner)+6.5rem)]"
                >
                    <div class="mb-8 flex flex-col gap-3">
                        <label for="guide-search" class="text-lg font-semibold"
                            >Find what you need</label
                        >
                        <div class="relative">
                            <AppIcon
                                name="search"
                                class="pointer-events-none absolute top-3.5 left-3.5 text-faint"
                            />
                            <input
                                id="guide-search"
                                v-model="search"
                                type="search"
                                placeholder="Search topics, roles or actions…"
                                class="h-12 field-input pl-11 text-base"
                            />
                        </div>
                        <p
                            v-if="search.trim()"
                            role="status"
                            class="text-sm text-soft"
                        >
                            {{ visibleSections.length }}
                            {{
                                visibleSections.length === 1
                                    ? 'topic'
                                    : 'topics'
                            }}
                            found
                        </p>
                    </div>

                    <div
                        v-if="visibleSections.length === 0"
                        class="flex flex-col items-start gap-3 rounded-2xl border border-line bg-surface p-6"
                    >
                        <AppIcon name="search" class="text-faint" />
                        <h2 class="text-lg font-semibold">No topics found</h2>
                        <p class="text-soft">
                            Try a shorter phrase, such as “password”, “patient”
                            or “release”.
                        </p>
                        <AppButton variant="secondary" @click="search = ''"
                            >Show all topics</AppButton
                        >
                    </div>

                    <article
                        v-for="section in visibleSections"
                        :id="section.id"
                        :key="section.id"
                        class="mb-6 scroll-mt-[calc(var(--banner)+6.5rem)] rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-7"
                    >
                        <p class="mb-2 text-sm font-medium text-brand-700">
                            {{ section.audience }}
                        </p>
                        <h2
                            class="text-2xl leading-snug font-semibold tracking-tight text-brand-950"
                        >
                            {{ section.title }}
                        </h2>
                        <p class="mt-2 mb-5 text-base text-soft">
                            {{ section.summary }}
                        </p>
                        <div
                            class="flex flex-col gap-3 text-base leading-relaxed text-soft"
                        >
                            <p
                                v-for="paragraph in section.paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                        <ol
                            class="mt-5 flex list-decimal flex-col gap-4 border-t border-line pt-5 pl-5 text-base leading-relaxed text-ink marker:font-semibold marker:text-brand-700"
                        >
                            <li
                                v-for="step in section.steps"
                                :key="step"
                                class="pl-1.5"
                            >
                                {{ step }}
                            </li>
                        </ol>
                    </article>
                </div>

                <GuideAssistant
                    :questions="questions"
                    :chat-available="chatAvailable"
                    :message-limit="messageLimit"
                    @open-section="openSection"
                />
            </div>

            <footer
                class="mt-8 border-t border-line pt-6 text-sm leading-relaxed text-faint"
            >
                ExpertHealth · Academic prototype for {{ page.props.setting }}.
                For access or account changes, contact your administrator or
                clinic.
            </footer>
        </main>
    </div>
</template>
