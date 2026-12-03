<script setup lang="ts">
import { ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import FormField from '@/components/base/FormField.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import { useApiForm } from '@/composables/useApiForm';
import type { ApiRoute, Wrapped } from '@/lib/api';

const props = defineProps<{ route: ApiRoute; subject: string }>();
const emit = defineEmits<{ reviewed: [value: unknown] }>();

const { fields, errors, processing, submit } = useApiForm(() => ({
    decision: 'approve' as 'approve' | 'reject',
    notes: '',
}));
const chosen = ref<'approve' | 'reject' | null>(null);

async function decide(decision: 'approve' | 'reject'): Promise<void> {
    fields.decision = decision;
    chosen.value = decision;
    const result = await submit<Wrapped<unknown>>(props.route);

    if (result) {
        emit('reviewed', result.data);
    }
}
</script>

<template>
    <PanelSection
        title="Clinical review"
        :help="`Approve this ${subject} only if you have checked it against a source you trust. The author cannot review their own work.`"
    >
        <div class="flex flex-col gap-3">
            <FormField
                label="Notes"
                for="review-notes"
                help="Required when you reject, so the author knows what to change."
                :error="errors.notes ?? errors.decision"
            >
                <textarea
                    id="review-notes"
                    v-model="fields.notes"
                    rows="3"
                    maxlength="1000"
                    class="field-input"
                />
            </FormField>
            <div class="flex gap-2">
                <AppButton
                    size="sm"
                    icon="check"
                    :loading="processing && chosen === 'approve'"
                    :disabled="processing"
                    @click="decide('approve')"
                    >Approve</AppButton
                >
                <AppButton
                    variant="secondary"
                    size="sm"
                    :loading="processing && chosen === 'reject'"
                    :disabled="processing"
                    @click="decide('reject')"
                    >Reject</AppButton
                >
            </div>
        </div>
    </PanelSection>
</template>
