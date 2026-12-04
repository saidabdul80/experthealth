<script setup lang="ts">
import { computed } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import ReplyText from '@/components/clinical/ReplyText.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useOptions } from '@/composables/useOptions';
import { formatTime } from '@/lib/format';
import type { ChatMessage, ConsultationAction } from '@/types';

const props = defineProps<{
    message: ChatMessage;
    /** First and last of a run of messages by the same author. */
    first: boolean;
    last: boolean;
    canRetry: boolean;
    /** Only the latest reply offers its next step. */
    canAct: boolean;
}>();
defineEmits<{
    retry: [content: string];
    action: [action: ConsultationAction];
}>();

const assistant = useAssistant();
const { user } = useCurrentUser();

const output = computed(() => props.message.assessment?.output ?? null);
const actions = useOptions<ConsultationAction>('consultation_actions');
const nextStep = computed(() =>
    props.canAct
        ? actions.value.find(
              (option) =>
                  option.value !== 'none' &&
                  option.value === output.value?.next_action,
          )
        : undefined,
);
const isOwn = computed(() => props.message.author === user.value?.name);
const failure = computed(() =>
    props.message.assessment?.status === 'failed'
        ? props.message.assessment.failure_message
        : null,
);
</script>

<template>
    <div
        v-if="message.role === 'user'"
        class="flex max-w-[82%] flex-col items-end gap-1 self-end"
    >
        <p v-if="first && !isOwn" class="text-[13px] text-soft">
            {{ message.author }}
        </p>
        <p
            :class="[
                'rounded-2xl bg-brand-700 px-4 py-2.5 text-[15px] leading-relaxed break-words whitespace-pre-line text-white',
                last && 'rounded-br-md',
            ]"
        >
            {{ message.content }}
        </p>
        <p v-if="last" class="text-xs text-faint tabular-nums">
            {{ formatTime(message.created_at) }}
        </p>
        <div
            v-if="failure"
            class="mt-1 flex max-w-sm items-start gap-2 rounded-xl border border-line bg-canvas px-3 py-2 text-[13px]"
        >
            <AppIcon name="alert" class="mt-px size-4 text-amber-700" />
            <div class="flex flex-col gap-1">
                <p>{{ failure }}</p>
                <button
                    v-if="canRetry"
                    type="button"
                    class="self-start font-medium text-brand-700 hover:underline"
                    @click="$emit('retry', message.content)"
                >
                    Try again
                </button>
            </div>
        </div>
    </div>

    <div v-else class="flex max-w-[88%] items-end gap-2.5">
        <span class="w-8 shrink-0">
            <span
                v-if="last"
                class="flex size-8 items-center justify-center rounded-full bg-brand-600 text-white"
                aria-hidden="true"
            >
                <AppIcon name="stethoscope" class="size-[18px]" />
            </span>
        </span>
        <div class="flex min-w-0 flex-col gap-1">
            <ReplyText
                :class="[
                    'rounded-2xl bg-well px-4 py-2.5',
                    last && 'rounded-bl-md',
                ]"
                :text="output?.reply ?? output?.summary ?? message.content"
            />
            <AppButton
                v-if="nextStep"
                variant="secondary"
                size="sm"
                class="self-start"
                @click="$emit('action', nextStep.value)"
                >{{ nextStep.label }}</AppButton
            >
            <p
                v-if="output?.reply_withheld"
                class="flex items-center gap-1.5 text-xs text-soft"
            >
                <AppIcon name="info" class="size-3.5" />
                Part of this reply was withheld by a safety check.
            </p>
            <p
                v-if="last"
                class="flex flex-wrap items-center gap-x-1.5 text-xs text-faint tabular-nums"
            >
                {{ assistant.short_name }}, provisional,
                {{ formatTime(message.created_at) }}
                <AppBadge
                    v-if="message.assessment?.is_demo_fixture"
                    tone="violet"
                    >Demo fixture</AppBadge
                >
            </p>
        </div>
    </div>
</template>
