<script setup lang="ts">
import { watch } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import FormField from '@/components/base/FormField.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useApiForm } from '@/composables/useApiForm';
import { toast } from '@/composables/useToast';
import { useOptions } from '@/composables/useOptions';
import type { Wrapped } from '@/lib/api';
import {
    store as storePatient,
    update as updatePatient,
} from '@/routes/api/patients';
import type { Patient } from '@/types';

const assistant = useAssistant();

const props = defineProps<{ open: boolean; patient?: Patient | null }>();
const emit = defineEmits<{ close: []; saved: [patient: Patient] }>();

const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    name: props.patient?.name ?? '',
    date_of_birth: props.patient?.date_of_birth ?? '',
    sex: (props.patient?.sex ?? null) as Patient['sex'] | null,
    phone: props.patient?.phone ?? '',
    address: props.patient?.address ?? '',
}));

watch(
    () => props.open,
    (open) => open && reset(),
);

const sexOptions = useOptions<Patient['sex']>('sexes');

const today = new Date().toISOString().slice(0, 10);

async function save(): Promise<void> {
    const result = await submit<Wrapped<Patient>>(
        props.patient ? updatePatient(props.patient.id) : storePatient(),
    );

    if (result) {
        toast.success(
            props.patient ? 'Patient updated.' : 'Patient registered.',
        );
        emit('saved', result.data);
    }
}
</script>

<template>
    <AppModal
        :open="open"
        :title="patient ? 'Edit patient' : 'Register patient'"
        :help="`Use synthetic details only. Identifying details stay in this database and are never sent to the ${assistant.short_name}.`"
        @close="emit('close')"
    >
        <form
            id="patient-form"
            class="flex flex-col gap-4"
            @submit.prevent="save"
        >
            <FormField
                label="Full name"
                for="patient-name"
                :error="errors.name"
            >
                <input
                    id="patient-name"
                    v-model="fields.name"
                    v-focus
                    required
                    maxlength="120"
                    autocomplete="off"
                    class="field-input"
                />
            </FormField>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    label="Date of birth"
                    for="patient-dob"
                    :help="`Rules use the calculated age. The exact date is never sent to the ${assistant.short_name}. If only the age is known, enter 1 January of the estimated year.`"
                    :error="errors.date_of_birth"
                >
                    <input
                        id="patient-dob"
                        v-model="fields.date_of_birth"
                        type="date"
                        required
                        min="1900-01-02"
                        :max="today"
                        class="field-input"
                    />
                </FormField>
                <FormField label="Sex" :error="errors.sex">
                    <SegmentedControl
                        v-model="fields.sex"
                        label="Sex"
                        :options="sexOptions"
                    />
                </FormField>
                <FormField
                    label="Phone"
                    for="patient-phone"
                    optional
                    :error="errors.phone"
                >
                    <input
                        id="patient-phone"
                        v-model="fields.phone"
                        type="tel"
                        maxlength="32"
                        autocomplete="off"
                        class="field-input"
                    />
                </FormField>
                <FormField
                    label="Address"
                    for="patient-address"
                    optional
                    :error="errors.address"
                >
                    <input
                        id="patient-address"
                        v-model="fields.address"
                        maxlength="255"
                        autocomplete="off"
                        class="field-input"
                    />
                </FormField>
            </div>
        </form>
        <template #footer>
            <AppButton variant="secondary" @click="emit('close')"
                >Cancel</AppButton
            >
            <AppButton type="submit" form="patient-form" :loading="processing">
                {{ patient ? 'Save changes' : 'Register patient' }}
            </AppButton>
        </template>
    </AppModal>
</template>
