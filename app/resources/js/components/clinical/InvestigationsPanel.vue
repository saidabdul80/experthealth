<script setup lang="ts">
import { computed, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import FormField from '@/components/base/FormField.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import { useApiForm } from '@/composables/useApiForm';
import { toast } from '@/composables/useToast';
import type { Wrapped } from '@/lib/api';
import {
    store as storeInvestigation,
    update as updateInvestigation,
} from '@/routes/api/consultations/investigations';
import type { Consultation, InvestigationRecord, ReferenceData } from '@/types';

const props = defineProps<{
    consultation: Consultation;
    reference: ReferenceData | null;
}>();
const emit = defineEmits<{ updated: [consultation: Consultation] }>();

const editable = computed(() => props.consultation.permissions.update);
const open = ref(false);
const editing = ref<InvestigationRecord | null>(null);

const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    investigation_id: null as number | null,
    status: 'requested' as InvestigationRecord['status'],
    result: '' as string | null,
    unit: '' as string | null,
    reference_range: '' as string | null,
}));

const statusOptions = computed(() => {
    const options: { value: InvestigationRecord['status']; label: string }[] = [
        { value: 'requested', label: 'Requested' },
        { value: 'resulted', label: 'Result' },
    ];

    return editing.value
        ? [...options, { value: 'cancelled' as const, label: 'Cancelled' }]
        : options;
});

function add(): void {
    editing.value = null;
    reset();
    open.value = true;
}

defineExpose({ add });

function edit(record: InvestigationRecord): void {
    editing.value = record;
    reset({
        investigation_id: record.investigation_id,
        status: record.status === 'requested' ? 'resulted' : record.status,
        result: record.result,
        unit: record.unit,
        reference_range: record.reference_range,
    });
    open.value = true;
}

function applyDefaults(): void {
    const item = props.reference?.investigations.find(
        (investigation) => investigation.id === fields.investigation_id,
    );
    fields.unit = item?.default_unit ?? '';
    fields.reference_range = item?.default_reference_range ?? '';
}

async function save(): Promise<void> {
    const route = editing.value
        ? updateInvestigation([props.consultation.id, editing.value.id])
        : storeInvestigation(props.consultation.id);
    const result = await submit<Wrapped<Consultation>>(route);

    if (result) {
        open.value = false;
        emit('updated', result.data);
        toast.success(
            fields.status === 'resulted'
                ? 'Result saved and checks updated.'
                : 'Investigation saved.',
        );
    }
}
</script>

<template>
    <PanelSection
        title="Investigations"
        :count="consultation.investigations.length"
    >
        <template v-if="editable" #actions>
            <AppButton
                variant="ghost"
                size="sm"
                icon="plus"
                :disabled="!reference"
                @click="add"
                >Add</AppButton
            >
        </template>

        <p
            v-if="consultation.investigations.length === 0"
            class="text-sm text-soft"
        >
            None requested.
        </p>
        <ul v-else class="flex flex-col gap-2.5">
            <li
                v-for="record in consultation.investigations"
                :key="record.id"
                class="flex items-start justify-between gap-3"
            >
                <div class="min-w-0">
                    <p class="text-sm font-medium">{{ record.name }}</p>
                    <p
                        v-if="record.result"
                        class="text-[13px] break-words text-soft"
                    >
                        {{ record.result }} {{ record.unit }}
                        <span v-if="record.reference_range" class="text-faint"
                            >(ref. {{ record.reference_range }})</span
                        >
                    </p>
                </div>
                <button
                    v-if="editable"
                    type="button"
                    class="rounded-full"
                    :aria-label="`Update ${record.name}`"
                    @click="edit(record)"
                >
                    <StatusBadge :status="record.status" />
                </button>
                <StatusBadge v-else :status="record.status" />
            </li>
        </ul>

        <AppModal
            :open="open"
            :title="editing ? editing.name : 'Add investigation'"
            size="sm"
            @close="open = false"
        >
            <form
                id="investigation-form"
                class="flex flex-col gap-4"
                @submit.prevent="save"
            >
                <FormField
                    v-if="!editing"
                    label="Investigation"
                    for="investigation"
                    :error="errors.investigation_id"
                >
                    <select
                        id="investigation"
                        v-model="fields.investigation_id"
                        required
                        class="field-input"
                        @change="applyDefaults"
                    >
                        <option :value="null" disabled>Choose one</option>
                        <option
                            v-for="item in reference?.investigations ?? []"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.name }}
                        </option>
                    </select>
                </FormField>
                <FormField label="Status" :error="errors.status">
                    <SegmentedControl
                        v-model="fields.status"
                        label="Status"
                        :options="statusOptions"
                    />
                </FormField>
                <template v-if="fields.status === 'resulted'">
                    <FormField
                        label="Result"
                        for="result"
                        help="Use positive or negative for rapid tests, or a number for measured values. Rules read this exactly as entered."
                        :error="errors.result"
                    >
                        <input
                            id="result"
                            v-model="fields.result"
                            v-focus
                            maxlength="255"
                            required
                            class="field-input"
                        />
                    </FormField>
                    <div class="grid grid-cols-2 gap-4">
                        <FormField
                            label="Unit"
                            for="unit"
                            optional
                            :error="errors.unit"
                        >
                            <input
                                id="unit"
                                v-model="fields.unit"
                                maxlength="32"
                                class="field-input"
                            />
                        </FormField>
                        <FormField
                            label="Reference range"
                            for="range"
                            optional
                            :error="errors.reference_range"
                        >
                            <input
                                id="range"
                                v-model="fields.reference_range"
                                maxlength="64"
                                class="field-input"
                            />
                        </FormField>
                    </div>
                </template>
            </form>
            <template #footer>
                <AppButton variant="secondary" @click="open = false"
                    >Cancel</AppButton
                >
                <AppButton
                    type="submit"
                    form="investigation-form"
                    :loading="processing"
                    >Save</AppButton
                >
            </template>
        </AppModal>
    </PanelSection>
</template>
