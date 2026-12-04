<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import FormField from '@/components/base/FormField.vue';
import { useAssistant } from '@/composables/useAssistant';
import type { CatalogueItem } from '@/types';

const assistant = useAssistant();

type SymptomLink = { symptom_id: number; relationship: string };

const props = defineProps<{
    symptoms: CatalogueItem[];
    known: { symptom_id: number; name: string }[];
    error?: string;
}>();
const model = defineModel<SymptomLink[]>({ required: true });

/** Linked symptoms may since have been deactivated, so keep their names. */
const names = computed(
    () =>
        new Map([
            ...props.known.map((item) => [item.symptom_id, item.name] as const),
            ...props.symptoms.map((item) => [item.id, item.name] as const),
        ]),
);
const available = computed(() => {
    const used = new Set(model.value.map((link) => link.symptom_id));

    return props.symptoms.filter((symptom) => !used.has(symptom.id));
});

function add(event: Event): void {
    const select = event.target as HTMLSelectElement;

    if (select.value) {
        model.value = [
            ...model.value,
            { symptom_id: Number(select.value), relationship: 'supporting' },
        ];
        select.value = '';
    }
}

function setRelationship(symptomId: number, event: Event): void {
    const relationship = (event.target as HTMLSelectElement).value;
    model.value = model.value.map((link) =>
        link.symptom_id === symptomId ? { ...link, relationship } : link,
    );
}

function remove(symptomId: number): void {
    model.value = model.value.filter((link) => link.symptom_id !== symptomId);
}
</script>

<template>
    <FormField
        label="Linked symptoms"
        for="disease-symptom-add"
        :help="`Descriptive only. Links help staff and the ${assistant.short_name}, and never trigger a rule.`"
        :error="error"
    >
        <ul v-if="model.length" class="flex flex-col gap-1.5">
            <li
                v-for="link in model"
                :key="link.symptom_id"
                class="flex items-center gap-2 text-sm"
            >
                <span class="min-w-0 flex-1 truncate">{{
                    names.get(link.symptom_id)
                }}</span>
                <select
                    class="field-input w-36 py-1.5"
                    :aria-label="`Relationship of ${names.get(link.symptom_id)}`"
                    :value="link.relationship"
                    @change="setRelationship(link.symptom_id, $event)"
                >
                    <option value="supporting">Supporting</option>
                    <option value="common">Common</option>
                    <option value="danger_sign">Danger sign</option>
                </select>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-faint hover:text-red-700"
                    :aria-label="`Remove ${names.get(link.symptom_id)}`"
                    @click="remove(link.symptom_id)"
                >
                    <AppIcon name="x" class="size-4" />
                </button>
            </li>
        </ul>
        <select id="disease-symptom-add" class="field-input" @change="add">
            <option value="">Add a symptom</option>
            <option
                v-for="symptom in available"
                :key="symptom.id"
                :value="symptom.id"
            >
                {{ symptom.name }}
            </option>
        </select>
    </FormField>
</template>
