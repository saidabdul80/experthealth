<script setup lang="ts">
import { ref } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import AppModal from '@/components/base/AppModal.vue';
import FormField from '@/components/base/FormField.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useApiForm } from '@/composables/useApiForm';
import { toast } from '@/composables/useToast';
import { useOptions } from '@/composables/useOptions';
import { api, ApiError } from '@/lib/api';
import {
    destroy as destroyHistory,
    store as storeHistory,
    update as updateHistory,
} from '@/routes/api/patients/medical-histories';
import type { MedicalHistory, Patient } from '@/types';

const assistant = useAssistant();

const props = defineProps<{ patient: Patient }>();
const emit = defineEmits<{ changed: [] }>();

const open = ref(false);
const editing = ref<MedicalHistory | null>(null);
const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    type: 'condition' as MedicalHistory['type'],
    description: '',
}));

function edit(history: MedicalHistory | null): void {
    editing.value = history;
    reset(
        history ? { type: history.type, description: history.description } : {},
    );
    open.value = true;
}

async function save(): Promise<void> {
    const saved = await submit(
        editing.value
            ? updateHistory([props.patient.id, editing.value.id])
            : storeHistory(props.patient.id),
    );

    if (saved) {
        open.value = false;
        emit('changed');
        toast.success('History saved.');
    }
}

async function remove(): Promise<void> {
    if (!editing.value) {
        return;
    }

    try {
        await api(destroyHistory([props.patient.id, editing.value.id]));
        open.value = false;
        emit('changed');
        toast.success('Entry removed.');
    } catch (failure) {
        toast.error((failure as ApiError).message);
    }
}

const historyTypes = useOptions('history_types');
</script>

<template>
    <PanelSection
        title="Medical history"
        :help="`Conditions, allergies and medicines carried across visits. Shown beside every consultation and shared with the ${assistant.short_name} after screening for identifying details.`"
    >
        <template #actions>
            <AppButton variant="ghost" size="sm" icon="plus" @click="edit(null)"
                >Add</AppButton
            >
        </template>
        <p v-if="!patient.medical_histories?.length" class="text-sm text-soft">
            Nothing recorded.
        </p>
        <ul v-else class="-mx-2 flex flex-col">
            <li v-for="item in patient.medical_histories" :key="item.id">
                <button
                    type="button"
                    class="flex w-full items-start justify-between gap-3 rounded-lg px-2 py-2 text-left text-sm hover:bg-canvas"
                    @click="edit(item)"
                >
                    <span class="min-w-0 break-words">{{
                        item.description
                    }}</span>
                    <span class="flex items-center gap-1.5">
                        <AppBadge
                            :tone="item.type === 'allergy' ? 'red' : 'neutral'"
                            class="capitalize"
                            >{{ item.type }}</AppBadge
                        >
                        <AppIcon name="edit" class="size-3.5 text-faint" />
                        <span class="sr-only">Edit</span>
                    </span>
                </button>
            </li>
        </ul>

        <AppModal
            :open="open"
            :title="editing ? 'Edit history' : 'Add history'"
            size="sm"
            @close="open = false"
        >
            <form
                id="history-form"
                class="flex flex-col gap-4"
                @submit.prevent="save"
            >
                <FormField label="Type" :error="errors.type">
                    <div class="overflow-x-auto">
                        <SegmentedControl
                            v-model="fields.type"
                            label="Type"
                            :options="historyTypes"
                        />
                    </div>
                </FormField>
                <FormField
                    label="Description"
                    for="history-description"
                    :error="errors.description"
                >
                    <textarea
                        id="history-description"
                        v-model="fields.description"
                        v-focus
                        rows="3"
                        maxlength="500"
                        required
                        class="field-input"
                    />
                </FormField>
            </form>
            <template #footer>
                <AppButton
                    v-if="editing"
                    variant="ghost"
                    icon="trash"
                    class="mr-auto"
                    @click="remove"
                    >Remove</AppButton
                >
                <AppButton variant="secondary" @click="open = false"
                    >Cancel</AppButton
                >
                <AppButton
                    type="submit"
                    form="history-form"
                    :loading="processing"
                    >Save</AppButton
                >
            </template>
        </AppModal>
    </PanelSection>
</template>
