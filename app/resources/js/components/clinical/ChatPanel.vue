<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import ChatComposer from '@/components/clinical/ChatComposer.vue';
import ChatMessageItem from '@/components/clinical/ChatMessageItem.vue';
import ReplyText from '@/components/clinical/ReplyText.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useConsultationChat } from '@/composables/useConsultationChat';
import { formatDay } from '@/lib/format';
import type { ChatMessage, Consultation, ConsultationAction } from '@/types';

const props = defineProps<{ consultationId: number; readOnly: boolean }>();
const emit = defineEmits<{
    updated: [consultation: Consultation];
    running: [value: boolean];
    action: [action: ConsultationAction];
}>();

const assistant = useAssistant();
const {
    messages,
    loading,
    error,
    reload,
    send,
    unsent,
    replyText,
    running,
    outgoing,
} = useConsultationChat(
    () => props.consultationId,
    (consultation) => emit('updated', consultation),
);

const draft = ref('');
const scroller = ref<HTMLElement | null>(null);

const isEmpty = computed(
    () => !loading.value && messages.value.length === 0 && !running.value,
);

function day(message: ChatMessage | undefined): string {
    return message ? formatDay(message.created_at) : '';
}

function sameAuthor(
    one: ChatMessage | undefined,
    two: ChatMessage | undefined,
): boolean {
    return (
        one !== undefined &&
        two !== undefined &&
        one.role === two.role &&
        one.author === two.author &&
        day(one) === day(two)
    );
}

const thread = computed(() =>
    messages.value.map((message, index) => ({
        message,
        day:
            day(message) === day(messages.value[index - 1])
                ? null
                : day(message),
        first: !sameAuthor(message, messages.value[index - 1]),
        last: !sameAuthor(message, messages.value[index + 1]),
    })),
);

const status = computed(() => {
    if (!running.value) {
        return null;
    }

    return replyText.value === '' ? 'Typing' : 'Updating suggestions';
});

async function scrollToEnd(): Promise<void> {
    await nextTick();
    scroller.value?.scrollTo({ top: scroller.value.scrollHeight });
}

watch([messages, outgoing, running, replyText], () => void scrollToEnd());
watch(running, (value) => emit('running', value));
watch(unsent, (value) => {
    if (value) {
        draft.value = [value, draft.value].filter(Boolean).join('\n');
        unsent.value = null;
    }
});
</script>

<template>
    <section
        class="@container flex flex-col overflow-hidden panel"
        :aria-label="assistant.name"
    >
        <header
            class="flex min-h-16 items-center gap-3 border-b border-line px-4 py-2.5"
        >
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"
                aria-hidden="true"
            >
                <AppIcon name="stethoscope" />
            </span>
            <div class="flex min-w-0 flex-col">
                <div class="flex items-center gap-1.5">
                    <h2 class="truncate leading-tight font-semibold">
                        {{ assistant.name }}
                    </h2>
                    <HelpTip :label="assistant.name">
                        A computer-based assistant, not a person. Names, phone
                        numbers, addresses, identifiers and birth dates are left
                        out of what is sent to its external service. Free text
                        is screened, but screening is not perfect, so do not
                        type identifying details.
                    </HelpTip>
                </div>
                <p class="text-[13px] text-soft" role="status">
                    {{ status ?? 'Decision support, for clinician review' }}
                </p>
            </div>
            <AppButton
                v-if="!readOnly"
                variant="secondary"
                size="sm"
                icon="refresh"
                class="ml-auto"
                aria-label="Run assessment"
                title="Run assessment"
                :disabled="running"
                @click="send(null)"
            >
                <span class="hidden @lg:inline">Run assessment</span>
            </AppButton>
        </header>

        <div
            ref="scroller"
            class="flex flex-1 flex-col gap-1.5 overflow-y-auto px-4 py-5"
            role="log"
            aria-live="polite"
        >
            <p
                v-if="loading && messages.length === 0"
                class="text-sm text-soft"
            >
                Loading conversation
            </p>
            <ErrorState
                v-else-if="error && messages.length === 0"
                :error="error"
                @retry="reload"
            />

            <div
                v-else-if="isEmpty"
                class="m-auto flex max-w-sm flex-col items-center gap-4 text-center"
            >
                <div class="flex flex-col gap-1.5">
                    <p class="text-lg font-semibold">Discuss this patient</p>
                    <p class="text-sm text-pretty text-soft">
                        The {{ assistant.short_name }} has read the recorded
                        findings, the matched rules and published guidance.
                    </p>
                </div>
                <AppButton
                    v-if="!readOnly"
                    variant="secondary"
                    icon="refresh"
                    @click="send(null)"
                    >Ask for an assessment</AppButton
                >
            </div>

            <template v-for="item in thread" :key="item.message.id">
                <p
                    v-if="item.day"
                    class="my-2 self-center rounded-full bg-well px-3 py-0.5 text-xs text-soft"
                >
                    {{ item.day }}
                </p>
                <ChatMessageItem
                    :class="item.first && 'mt-2.5'"
                    :message="item.message"
                    :first="item.first"
                    :last="item.last"
                    :can-retry="
                        !readOnly &&
                        !running &&
                        item.message.id === messages.at(-1)?.id
                    "
                    :can-act="
                        !readOnly &&
                        !running &&
                        item.message.id === messages.at(-1)?.id
                    "
                    @retry="send($event)"
                    @action="emit('action', $event)"
                />
            </template>

            <p
                v-for="(turn, index) in outgoing"
                :key="turn.key"
                :class="[
                    'mt-2.5 max-w-[82%] self-end rounded-2xl rounded-br-md bg-brand-700 px-4 py-2.5 text-[15px] leading-relaxed break-words whitespace-pre-line text-white',
                    index > 0 && 'order-last opacity-70',
                ]"
            >
                {{ turn.content }}
            </p>

            <!-- Announced once it is complete, not while it is being written. -->
            <div
                v-if="running"
                class="mt-2.5 flex max-w-[88%] items-end gap-2.5"
                aria-hidden="true"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"
                >
                    <AppIcon name="stethoscope" class="size-[18px]" />
                </span>
                <ReplyText
                    v-if="replyText"
                    class="min-w-0 rounded-2xl rounded-bl-md bg-well px-4 py-2.5"
                    :text="replyText"
                />
                <p
                    v-else
                    class="flex gap-1 rounded-2xl rounded-bl-md bg-well px-4 py-4"
                >
                    <span
                        v-for="dot in 3"
                        :key="dot"
                        class="size-2 animate-typing rounded-full bg-faint"
                        :style="{ animationDelay: `${dot * 160}ms` }"
                    />
                </p>
            </div>
        </div>

        <ChatComposer v-if="!readOnly" v-model="draft" @send="send" />
        <p v-else class="border-t border-line px-4 py-3 text-sm text-soft">
            This consultation is completed. The conversation is read-only.
        </p>
    </section>
</template>
