<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import BrandMark from '@/components/base/BrandMark.vue';
import ReplyText from '@/components/clinical/ReplyText.vue';
import { api, ApiError } from '@/lib/api';
import { dashboard, login } from '@/routes';
import { chat } from '@/routes/docs';

type Section = {
    id: string;
    title: string;
    audience: string;
    summary: string;
    paragraphs: string[];
    steps: string[];
};

type Source = { id: string; title: string };
type Message = {
    role: 'user' | 'assistant';
    content: string;
    sources?: Source[];
};

const props = defineProps<{
    sections: Section[];
    questions: string[];
    chatAvailable: boolean;
    messageLimit: number;
}>();

const page = usePage();
const search = ref('');
const question = ref('');
const messages = ref<Message[]>([]);
const processing = ref(false);
const error = ref('');
const conversation = ref<HTMLElement>();
const composer = ref<HTMLTextAreaElement>();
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

async function scrollChat(): Promise<void> {
    await nextTick();
    conversation.value?.scrollTo({ top: conversation.value.scrollHeight });
}

async function openSection(id: string): Promise<void> {
    search.value = '';
    await nextTick();
    document.getElementById(id)?.scrollIntoView({ block: 'start' });
}

async function send(suggestion?: string): Promise<void> {
    const message = (suggestion ?? question.value).trim();

    if (
        !props.chatAvailable ||
        processing.value ||
        !message ||
        message.length > props.messageLimit
    ) {
        return;
    }

    const history = messages.value
        .slice(-8)
        .map(({ role, content }) => ({ role, content }));
    messages.value.push({ role: 'user', content: message });
    question.value = '';
    error.value = '';
    processing.value = true;
    void scrollChat();

    try {
        const response = await api<{
            data: { reply: string; sources: Source[] };
        }>(chat(), { message, history });
        messages.value.push({
            role: 'assistant',
            content: response.data.reply,
            sources: response.data.sources,
        });
    } catch (failure) {
        messages.value.pop();
        question.value = message;
        error.value =
            failure instanceof ApiError && failure.status < 500
                ? failure.message
                : 'The guide assistant is unavailable right now. You can still search and read the guide. Please try again later.';
    } finally {
        processing.value = false;
        void scrollChat();
        await nextTick();
        composer.value?.focus();
    }
}

function clearChat(): void {
    messages.value = [];
    question.value = '';
    error.value = '';
}

function onComposerKey(event: KeyboardEvent): void {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        void send();
    }
}
</script>

<template>
    <div class="min-h-dvh">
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

        <header class="sticky top-0 z-30 border-b border-line bg-surface">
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
                    class="sticky top-26 hidden max-h-[calc(100dvh-8rem)] overflow-y-auto pb-4 xl:block"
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

                <div id="guide-content" class="min-w-0 scroll-mt-26">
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
                        class="mb-6 scroll-mt-26 rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-7"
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

                <aside
                    id="guide-assistant"
                    class="min-w-0 scroll-mt-26 lg:sticky lg:top-26"
                    aria-labelledby="assistant-title"
                >
                    <section
                        class="overflow-hidden rounded-2xl border border-line bg-surface shadow-card"
                    >
                        <header
                            class="flex items-center justify-between gap-3 border-b border-brand-800 bg-brand-950 px-5 py-4 text-white"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex size-10 items-center justify-center rounded-xl bg-white/10"
                                    ><AppIcon
                                        name="sparkle"
                                        class="text-brand-200"
                                /></span>
                                <div>
                                    <h2
                                        id="assistant-title"
                                        class="font-semibold"
                                    >
                                        Guide assistant
                                    </h2>
                                    <p class="text-sm text-brand-100/80">
                                        AI help with using the system
                                    </p>
                                </div>
                            </div>
                            <button
                                v-if="messages.length"
                                type="button"
                                :disabled="processing"
                                class="rounded-lg p-2 text-brand-100 transition-colors hover:bg-white/10 disabled:opacity-50"
                                aria-label="Clear chat"
                                title="Clear chat"
                                @click="clearChat"
                            >
                                <AppIcon name="refresh" class="size-4" />
                            </button>
                        </header>

                        <div
                            ref="conversation"
                            role="log"
                            aria-label="Conversation with the guide assistant"
                            aria-live="polite"
                            :aria-busy="processing"
                            class="flex max-h-[28rem] min-h-60 flex-col gap-5 overflow-y-auto p-5 lg:max-h-[calc(100dvh-27rem)]"
                        >
                            <div
                                v-if="messages.length === 0"
                                class="flex flex-col gap-4"
                            >
                                <div>
                                    <p class="font-semibold text-brand-950">
                                        What would you like to do?
                                    </p>
                                    <p
                                        class="mt-1 text-sm leading-relaxed text-soft"
                                    >
                                        I can explain the pages, permissions and
                                        steps in this guide. Ask a question in
                                        your own words.
                                    </p>
                                </div>
                                <div
                                    v-if="chatAvailable"
                                    class="flex flex-col items-start gap-2"
                                >
                                    <button
                                        v-for="suggestion in questions"
                                        :key="suggestion"
                                        type="button"
                                        class="w-full rounded-xl border border-line bg-canvas px-3.5 py-3 text-left text-sm leading-snug text-brand-900 transition-colors hover:border-brand-300 hover:bg-brand-50"
                                        :disabled="processing"
                                        @click="send(suggestion)"
                                    >
                                        {{ suggestion }}
                                    </button>
                                </div>
                                <p
                                    v-else
                                    class="rounded-xl bg-canvas p-4 text-sm leading-relaxed text-soft"
                                >
                                    AI help is unavailable right now. You can
                                    still search and read every topic in the
                                    guide.
                                </p>
                            </div>

                            <div
                                v-for="(message, index) in messages"
                                :key="index"
                                :class="[
                                    'flex min-w-0 flex-col gap-2',
                                    message.role === 'user'
                                        ? 'ml-5 rounded-xl bg-brand-50 px-4 py-3'
                                        : 'pr-1',
                                ]"
                            >
                                <p class="text-xs font-semibold text-faint">
                                    {{
                                        message.role === 'user'
                                            ? 'You'
                                            : 'Guide assistant'
                                    }}
                                </p>
                                <ReplyText :text="message.content" />
                                <div
                                    v-if="message.sources?.length"
                                    class="mt-1 flex flex-col items-start gap-2 border-t border-line pt-3"
                                >
                                    <p class="text-xs font-medium text-faint">
                                        Read in the guide
                                    </p>
                                    <a
                                        v-for="source in message.sources"
                                        :key="source.id"
                                        :href="`#${source.id}`"
                                        class="inline-flex items-center gap-1.5 rounded-lg text-sm font-medium text-brand-700 underline decoration-brand-200 underline-offset-4"
                                        @click.prevent="openSection(source.id)"
                                        ><AppIcon
                                            name="book"
                                            class="size-3.5"
                                        />{{ source.title }}</a
                                    >
                                </div>
                            </div>
                            <p
                                v-if="processing"
                                role="status"
                                class="flex items-center gap-2 text-sm text-faint"
                            >
                                <span
                                    class="size-3.5 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600"
                                    aria-hidden="true"
                                />Finding the right steps…
                            </p>
                        </div>

                        <form
                            class="border-t border-line p-4"
                            @submit.prevent="send()"
                        >
                            <p
                                v-if="error"
                                role="alert"
                                class="mb-3 rounded-lg bg-red-50 p-3 text-sm leading-relaxed text-red-800"
                            >
                                {{ error }}
                            </p>
                            <label for="guide-question" class="sr-only"
                                >Ask about using ExpertHealth</label
                            >
                            <textarea
                                id="guide-question"
                                ref="composer"
                                v-model="question"
                                :maxlength="messageLimit"
                                :disabled="processing || !chatAvailable"
                                :placeholder="
                                    chatAvailable
                                        ? 'How do I…'
                                        : 'AI help is unavailable'
                                "
                                rows="3"
                                class="min-h-22 field-input resize-y text-base"
                                aria-describedby="guide-chat-privacy guide-question-limit"
                                @keydown="onComposerKey"
                            />
                            <div
                                class="mt-2 flex items-center justify-between gap-3"
                            >
                                <span
                                    id="guide-question-limit"
                                    class="text-xs text-faint"
                                    >{{ question.length }} /
                                    {{ messageLimit }}</span
                                >
                                <AppButton
                                    type="submit"
                                    size="sm"
                                    icon="send"
                                    :loading="processing"
                                    :disabled="
                                        !chatAvailable || !question.trim()
                                    "
                                    >Ask</AppButton
                                >
                            </div>
                        </form>
                    </section>
                    <p
                        id="guide-chat-privacy"
                        class="mt-3 px-1 text-xs leading-relaxed text-faint"
                    >
                        Answers use this guide and may contain mistakes.
                        Questions go to an AI service. This chat cannot access
                        patient records. Don’t share personal details, medical
                        information or passwords.
                    </p>
                </aside>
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
