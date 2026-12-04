<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import { useAssistant } from '@/composables/useAssistant';

const draft = defineModel<string>({ required: true });
const emit = defineEmits<{ send: [content: string] }>();

const assistant = useAssistant();
const field = ref<HTMLTextAreaElement | null>(null);
const max = computed(() => assistant.value.max_message_characters);
const isNearLimit = computed(() => draft.value.length > max.value * 0.9);

/** Grows with the text, up to the limit set by the class. */
watch(
    draft,
    async () => {
        await nextTick();

        if (field.value) {
            field.value.style.height = 'auto';
            field.value.style.height = `${field.value.scrollHeight}px`;
        }
    },
    { flush: 'post' },
);

function send(): void {
    const content = draft.value.trim();

    if (content !== '') {
        draft.value = '';
        emit('send', content);
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        send();
    }
}
</script>

<template>
    <form
        class="flex flex-col gap-1.5 border-t border-line p-3"
        @submit.prevent="send"
    >
        <div
            class="flex items-end gap-2 rounded-3xl border border-line-strong bg-surface p-1.5 pl-4 focus-within:border-transparent focus-within:outline-2 focus-within:-outline-offset-1 focus-within:outline-brand-500"
        >
            <textarea
                ref="field"
                v-model="draft"
                rows="1"
                :maxlength="max"
                :aria-label="`Message to the ${assistant.short_name}`"
                :placeholder="`Message the ${assistant.short_name}`"
                class="max-h-40 min-w-0 flex-1 resize-none py-2 text-[15px] leading-snug outline-none placeholder:text-faint"
                @keydown="onKeydown"
            />
            <AppButton
                type="submit"
                icon="send"
                aria-label="Send"
                class="rounded-full px-3"
                :disabled="draft.trim() === ''"
            />
        </div>
        <p
            v-if="isNearLimit"
            class="px-4 text-right text-xs text-faint tabular-nums"
        >
            {{ draft.length }} of {{ max }}
        </p>
    </form>
</template>
