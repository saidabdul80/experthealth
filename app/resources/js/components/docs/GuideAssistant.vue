<script setup lang="ts">
import { nextTick, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import ReplyText from '@/components/clinical/ReplyText.vue';
import { useTypewriter } from '@/composables/useTypewriter';
import { ApiError, apiStream } from '@/lib/api';
import { chat } from '@/routes/docs';

type Source = { id: string; title: string };
type Message = {
    role: 'user' | 'assistant';
    content: string;
    sources?: Source[];
};

const props = defineProps<{
    questions: string[];
    chatAvailable: boolean;
    messageLimit: number;
}>();

const emit = defineEmits<{ 'open-section': [id: string] }>();

const question = ref('');
const messages = ref<Message[]>([]);
const processing = ref(false);
const error = ref('');
const conversation = ref<HTMLElement>();
const composer = ref<HTMLTextAreaElement>();
const {
    shown: replyShown,
    push: pushReply,
    clear: clearReply,
    caughtUp,
} = useTypewriter();

async function scrollChat(): Promise<void> {
    await nextTick();
    conversation.value?.scrollTo({ top: conversation.value.scrollHeight });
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
        const response = await apiStream<{
            data: { reply: string; sources: Source[] };
        }>(chat(), { message, history }, {}, (text) => {
            pushReply(text);
            void scrollChat();
        });
        await caughtUp();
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
        clearReply();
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
    <aside
        id="guide-assistant"
        class="min-w-0 scroll-mt-[calc(var(--banner)+6.5rem)] lg:sticky lg:top-[calc(var(--banner)+6.5rem)]"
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
                        ><AppIcon name="sparkle" class="text-brand-200"
                    /></span>
                    <div>
                        <h2 id="assistant-title" class="font-semibold">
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
                class="flex max-h-[28rem] min-h-60 flex-col gap-5 overflow-y-auto p-5 lg:max-h-[calc(100dvh-27rem-var(--banner))]"
            >
                <div v-if="messages.length === 0" class="flex flex-col gap-4">
                    <div>
                        <p class="font-semibold text-brand-950">
                            What would you like to do?
                        </p>
                        <p class="mt-1 text-sm leading-relaxed text-soft">
                            I can explain the pages, permissions and steps in
                            this guide. Ask a question in your own words.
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
                        AI help is unavailable right now. You can still search
                        and read every topic in the guide.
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
                            message.role === 'user' ? 'You' : 'Guide assistant'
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
                            @click.prevent="emit('open-section', source.id)"
                            ><AppIcon name="book" class="size-3.5" />{{
                                source.title
                            }}</a
                        >
                    </div>
                </div>
                <div
                    v-if="processing && replyShown"
                    class="flex min-w-0 flex-col gap-2 pr-1"
                    aria-busy="true"
                >
                    <p class="text-xs font-semibold text-faint">
                        Guide assistant
                    </p>
                    <ReplyText :text="replyShown" />
                </div>
                <p
                    v-else-if="processing"
                    role="status"
                    class="flex items-center gap-2 text-sm text-faint"
                >
                    <span
                        class="size-3.5 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600"
                        aria-hidden="true"
                    />Finding the right steps…
                </p>
            </div>

            <form class="border-t border-line p-4" @submit.prevent="send()">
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
                        chatAvailable ? 'How do I…' : 'AI help is unavailable'
                    "
                    rows="3"
                    class="min-h-22 field-input resize-y text-base"
                    aria-describedby="guide-chat-privacy guide-question-limit"
                    @keydown="onComposerKey"
                />
                <div class="mt-2 flex items-center justify-between gap-3">
                    <span id="guide-question-limit" class="text-xs text-faint"
                        >{{ question.length }} / {{ messageLimit }}</span
                    >
                    <AppButton
                        type="submit"
                        size="sm"
                        icon="send"
                        :loading="processing"
                        :disabled="!chatAvailable || !question.trim()"
                        >Ask</AppButton
                    >
                </div>
            </form>
        </section>
        <p
            id="guide-chat-privacy"
            class="mt-3 px-1 text-xs leading-relaxed text-faint"
        >
            Answers use this guide and may contain mistakes. Questions go to an
            AI service. This chat cannot access patient records. Don’t share
            personal details, medical information or passwords.
        </p>
    </aside>
</template>
