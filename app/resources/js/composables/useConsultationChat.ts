import { computed, ref } from 'vue';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { useTypewriter } from '@/composables/useTypewriter';
import { ApiError, apiStream, idempotencyKey } from '@/lib/api';
import type { Wrapped } from '@/lib/api';
import { store as storeAssessment } from '@/routes/api/consultations/assessments';
import {
    index as messagesIndex,
    store as storeMessage,
} from '@/routes/api/consultations/messages';
import type { AssessmentReply, ChatMessage, Consultation } from '@/types';

/** `null` content asks for an assessment without a message. */
type Turn = { content: string | null; key: string; sentAt: string };

/**
 * One conversation: messages already saved, the turn in progress, and messages
 * written while that turn is still being finished.
 */
export function useConsultationChat(
    consultationId: () => number,
    onUpdated: (consultation: Consultation) => void,
) {
    const { data, loading, error, reload } = useResource<
        Wrapped<ChatMessage[]>
    >(() => messagesIndex(consultationId()));
    const messages = computed(() => data.value?.data ?? []);

    const current = ref<Turn | null>(null);
    const queue = ref<Turn[]>([]);
    const reply = useTypewriter();
    const unsent = ref<string | null>(null);

    /** Kept for a resend after a lost connection, so the server can deduplicate. */
    let retry: Turn | null = null;

    async function append(result: AssessmentReply): Promise<void> {
        // Earlier messages that failed to load must not look as if they are gone.
        if (data.value === null) {
            await reload();

            return;
        }

        const known = new Set(messages.value.map((message) => message.id));

        data.value = {
            data: [
                ...messages.value,
                ...result.messages
                    .filter((message) => !known.has(message.id))
                    .map((message) => ({
                        ...message,
                        assessment: message.assessment ?? result.assessment,
                    })),
            ],
        };
    }

    function reportFailure(turn: Turn, failure: ApiError): void {
        // The request may still be running only if no answer arrived.
        retry = [0, 409].includes(failure.status) ? turn : null;
        unsent.value = [turn, ...queue.value]
            .map((item) => item.content)
            .filter((content) => content !== null)
            .join('\n');
        queue.value = [];
        toast.error(failure.fields.content ?? failure.message);
    }

    async function run(turn: Turn): Promise<void> {
        current.value = turn;

        try {
            const result = await apiStream<Wrapped<AssessmentReply>>(
                turn.content === null
                    ? storeAssessment(consultationId())
                    : storeMessage(consultationId()),
                turn.content === null ? {} : { content: turn.content },
                { 'Idempotency-Key': turn.key },
                reply.push,
            );

            retry = null;
            onUpdated(result.data.consultation);

            if (result.data.assessment.status === 'failed') {
                if (turn.content === null) {
                    toast.error(result.data.assessment.failure_message ?? '');
                }
            } else {
                await reply.caughtUp();
            }

            await append(result.data);
        } catch (failure) {
            reportFailure(turn, failure as ApiError);
        } finally {
            reply.clear();
            current.value = null;
        }

        const next = queue.value.shift();

        if (next) {
            void run(next);
        }
    }

    function send(content: string | null): void {
        const turn =
            retry?.content === content
                ? retry
                : {
                      content,
                      key: idempotencyKey(),
                      sentAt: new Date().toISOString(),
                  };

        if (current.value) {
            queue.value.push(turn);
        } else {
            void run(turn);
        }
    }

    return {
        messages,
        loading,
        error,
        reload,
        send,
        /** Text that could not be sent, to put back in the composer. */
        unsent,
        replyText: reply.shown,
        running: computed(() => current.value !== null),
        /** Messages that are written but not yet saved. */
        outgoing: computed(() =>
            [current.value, ...queue.value].filter(
                (turn): turn is Turn => turn !== null && turn.content !== null,
            ),
        ),
    };
}
