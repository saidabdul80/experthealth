<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import { toast } from '@/composables/useToast';
import { useResource } from '@/composables/useResource';
import { api, ApiError, idempotencyKey } from '@/lib/api';
import type { Wrapped } from '@/lib/api';
import { formatDateTime } from '@/lib/format';
import { store as storeAssessment } from '@/routes/api/consultations/assessments';
import {
    index as messagesIndex,
    store as storeMessage,
} from '@/routes/api/consultations/messages';
import type { AssessmentReply, ChatMessage, Consultation } from '@/types';

const props = defineProps<{ consultationId: number; readOnly: boolean }>();
const emit = defineEmits<{ updated: [consultation: Consultation] }>();

const { data, loading, error } = useResource<Wrapped<ChatMessage[]>>(() =>
    messagesIndex(props.consultationId),
);
const messages = computed(() => data.value?.data ?? []);

const draft = ref('');
const pending = ref<string | null>(null);
const running = ref(false);
const scroller = ref<HTMLElement | null>(null);

/** Kept for a resend after a lost connection, so the server can deduplicate. */
let retry: { content: string | null; key: string } | null = null;

const MAX_LENGTH = 2000;

const starters = [
    'What should I ask or examine next?',
    'Which conditions fit these findings?',
    'Which investigations would help most?',
];

async function scrollToEnd(): Promise<void> {
    await nextTick();
    scroller.value?.scrollTo({ top: scroller.value.scrollHeight });
}

watch([messages, pending, running], () => void scrollToEnd());

async function run(content: string | null): Promise<void> {
    if (running.value) {
        return;
    }

    const request =
        retry?.content === content ? retry : { content, key: idempotencyKey() };
    retry = request;
    running.value = true;
    pending.value = content;

    try {
        const reply = await api<Wrapped<AssessmentReply>>(
            content === null
                ? storeAssessment(props.consultationId)
                : storeMessage(props.consultationId),
            content === null ? {} : { content },
            { 'Idempotency-Key': request.key },
        );

        retry = null;
        const known = new Set(messages.value.map((message) => message.id));
        data.value = {
            data: [
                ...messages.value,
                ...reply.data.messages
                    .filter((message) => !known.has(message.id))
                    .map((message) => ({
                        ...message,
                        assessment: message.assessment ?? reply.data.assessment,
                    })),
            ],
        };
        emit('updated', reply.data.consultation);

        if (reply.data.assessment.status === 'failed' && content === null) {
            toast.error(
                reply.data.assessment.failure_message ??
                    'The Health Expert did not respond.',
            );
        }
    } catch (failure) {
        const apiError = failure as ApiError;
        draft.value = content ?? draft.value;

        // The request may still be running only if no answer arrived.
        if (apiError.status !== 0 && apiError.status !== 409) {
            retry = null;
        }

        toast.error(apiError.fields.content ?? apiError.message);
    } finally {
        running.value = false;
        pending.value = null;
    }
}

function send(): void {
    const content = draft.value.trim();

    if (content === '' || running.value) {
        return;
    }

    draft.value = '';
    void run(content);
}

function fill(text: string): void {
    draft.value = text;
    document.getElementById('chat-composer')?.focus();
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        send();
    }
}

const lastId = computed(() => messages.value.at(-1)?.id);
</script>

<template>
    <section
        class="@container flex flex-col overflow-hidden panel"
        aria-label="Intelligent Health Expert"
    >
        <header
            class="flex min-h-15 items-center gap-2 border-b border-line px-5 py-2.5"
        >
            <span
                class="mr-1 hidden size-9 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white @lg:flex"
            >
                <AppIcon name="sparkle" />
            </span>
            <h2 class="leading-tight font-semibold text-balance">
                Intelligent Health Expert
            </h2>
            <HelpTip label="Intelligent Health Expert">
                A computer-based assistant, not a person. Names, phone numbers,
                addresses, identifiers and birth dates are left out of what is
                sent to its external service. Free text is screened, but
                screening is not perfect, so do not type identifying details.
            </HelpTip>
            <AppButton
                v-if="!readOnly"
                variant="secondary"
                size="sm"
                icon="refresh"
                class="-mr-1 ml-auto"
                :loading="running && pending === null"
                :disabled="running"
                @click="run(null)"
            >
                Run assessment
            </AppButton>
        </header>

        <div
            ref="scroller"
            class="flex flex-1 flex-col gap-5 overflow-y-auto px-5 py-5"
            aria-live="polite"
        >
            <p v-if="loading && !data" class="text-sm text-soft">
                Loading conversation
            </p>
            <p v-else-if="error && !data" class="text-sm text-red-700">
                {{ error.message }}
            </p>

            <div
                v-else-if="
                    messages.length === 0 && pending === null && !running
                "
                class="m-auto flex max-w-sm flex-col items-center gap-5 text-center"
            >
                <div class="flex flex-col gap-1.5">
                    <p class="text-lg font-semibold">
                        Ask about this consultation
                    </p>
                    <p class="text-sm text-pretty text-soft">
                        The Health Expert sees the recorded findings, the
                        matched rules and published guidance.
                    </p>
                </div>
                <div v-if="!readOnly" class="flex w-full flex-col gap-2">
                    <button
                        v-for="starter in starters"
                        :key="starter"
                        type="button"
                        class="rounded-xl border border-line px-4 py-2.5 text-left text-sm transition-colors hover:border-brand-400 hover:bg-brand-50"
                        @click="fill(starter)"
                    >
                        {{ starter }}
                    </button>
                </div>
            </div>

            <template v-for="message in messages" :key="message.id">
                <div
                    v-if="message.role === 'user'"
                    class="flex max-w-[85%] flex-col items-end gap-1 self-end"
                >
                    <p
                        class="rounded-2xl rounded-br-md bg-brand-700 px-4 py-2.5 text-sm leading-relaxed break-words whitespace-pre-line text-white"
                    >
                        {{ message.content }}
                    </p>
                    <p class="text-[13px] text-faint">
                        {{ message.author }},
                        {{ formatDateTime(message.created_at) }}
                    </p>
                    <div
                        v-if="message.assessment?.status === 'failed'"
                        class="mt-1 flex max-w-sm items-start gap-2 rounded-xl border border-line bg-canvas px-3 py-2 text-[13px]"
                    >
                        <AppIcon
                            name="alert"
                            class="mt-px size-4 text-amber-700"
                        />
                        <div class="flex flex-col gap-1">
                            <p>{{ message.assessment.failure_message }}</p>
                            <button
                                v-if="!readOnly && message.id === lastId"
                                type="button"
                                class="self-start font-medium text-brand-700 hover:underline"
                                :disabled="running"
                                @click="run(message.content)"
                            >
                                Try again
                            </button>
                        </div>
                    </div>
                </div>

                <div v-else class="flex max-w-[92%] flex-col gap-1.5">
                    <div
                        class="flex flex-col gap-4 provisional rounded-bl-md px-4 py-3.5"
                    >
                        <p
                            class="text-sm leading-relaxed break-words whitespace-pre-line"
                        >
                            {{
                                message.assessment?.output?.summary ??
                                message.content
                            }}
                        </p>
                        <div
                            v-if="
                                message.assessment?.output?.follow_up_questions
                                    .length
                            "
                            class="flex flex-col gap-1.5"
                        >
                            <p class="eyebrow">Questions to ask</p>
                            <template
                                v-for="question in message.assessment.output
                                    .follow_up_questions"
                                :key="question"
                            >
                                <button
                                    v-if="!readOnly"
                                    type="button"
                                    class="rounded-xl bg-canvas px-3 py-2 text-left text-sm leading-snug transition-colors hover:bg-brand-50"
                                    @click="fill(`${question}\n`)"
                                >
                                    {{ question }}
                                </button>
                                <p v-else class="text-sm leading-snug">
                                    {{ question }}
                                </p>
                            </template>
                        </div>
                    </div>
                    <p
                        class="flex flex-wrap items-center gap-x-2 text-[13px] text-faint"
                    >
                        <span>Health Expert, provisional,</span>
                        <AppBadge
                            v-if="message.assessment?.is_demo_fixture"
                            tone="violet"
                            >Demo fixture</AppBadge
                        >
                        {{ formatDateTime(message.created_at) }}
                    </p>
                </div>
            </template>

            <p
                v-if="pending !== null"
                class="max-w-[85%] self-end rounded-2xl rounded-br-md bg-brand-700 px-4 py-2.5 text-sm whitespace-pre-line text-white opacity-70"
            >
                {{ pending }}
            </p>
            <div
                v-if="running"
                class="flex items-center gap-2 text-sm text-soft"
                role="status"
            >
                <span
                    class="size-4 animate-spin rounded-full border-2 border-brand-600 border-r-transparent"
                />
                Reviewing findings. This can take up to a minute.
            </div>
        </div>

        <form
            v-if="!readOnly"
            class="flex flex-col gap-1.5 border-t border-line p-3"
            @submit.prevent="send"
        >
            <div
                class="flex items-end gap-2 rounded-2xl border border-line-strong bg-surface p-1.5 pl-3.5 focus-within:border-transparent focus-within:outline-2 focus-within:-outline-offset-1 focus-within:outline-brand-500"
            >
                <textarea
                    id="chat-composer"
                    v-model="draft"
                    rows="2"
                    :maxlength="MAX_LENGTH"
                    aria-label="Message to the Health Expert"
                    placeholder="Describe what the patient reported, or ask a question"
                    class="max-h-40 min-w-0 flex-1 resize-none py-1.5 text-[15px] leading-snug outline-none placeholder:text-faint"
                    @keydown="onKeydown"
                />
                <AppButton
                    type="submit"
                    icon="send"
                    aria-label="Send"
                    :disabled="draft.trim() === '' || running"
                >
                    <span class="hidden sm:inline">Send</span>
                </AppButton>
            </div>
            <p
                v-if="draft.length > MAX_LENGTH - 200"
                class="text-right text-xs text-faint tabular-nums"
            >
                {{ draft.length }} of {{ MAX_LENGTH }}
            </p>
        </form>
        <p v-else class="border-t border-line px-4 py-3 text-sm text-soft">
            This consultation is completed. The conversation is read-only.
        </p>
    </section>
</template>
