<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import {
    groupFields,
    leafFor,
    OPERATOR_LABELS,
    operatorsFor,
} from '@/lib/rules';
import type { ConditionLeaf, ConditionOperator, RuleField } from '@/types';

const props = defineProps<{ fields: RuleField[]; disabled: boolean }>();
const model = defineModel<ConditionLeaf>({ required: true });
defineEmits<{ remove: [] }>();

const field = computed(() =>
    props.fields.find((item) => item.field === model.value.field),
);
const groups = computed(() => groupFields(props.fields));
const operators = computed(() => operatorsFor(field.value));
const list = computed(() =>
    Array.isArray(model.value.value) ? model.value.value : [],
);

function changeField(event: Event): void {
    const name = (event.target as HTMLSelectElement).value;
    const next = props.fields.find((item) => item.field === name);

    if (next) {
        model.value = leafFor(next, operatorsFor(next)[0]!);
    }
}

function changeOperator(event: Event): void {
    const operator = (event.target as HTMLSelectElement)
        .value as ConditionOperator;

    if (field.value) {
        const next = leafFor(field.value, operator);
        const keepsValue =
            !Array.isArray(next.value) &&
            next.value !== undefined &&
            !Array.isArray(model.value.value) &&
            model.value.value !== undefined &&
            model.value.value !== null;

        model.value = keepsValue ? { ...next, value: model.value.value } : next;
    }
}

function setValue(value: ConditionLeaf['value']): void {
    model.value = { ...model.value, value };
}

function setNumber(event: Event, position?: number): void {
    const value = (event.target as HTMLInputElement).valueAsNumber;

    if (Number.isNaN(value)) {
        return;
    }

    if (position === undefined) {
        setValue(value);
    } else {
        setValue(
            list.value.map((item, index) =>
                index === position ? value : item,
            ),
        );
    }
}

function toggleOption(option: string): void {
    const next = list.value.includes(option)
        ? list.value.filter((item) => item !== option)
        : [...list.value, option];

    if (next.length > 0) {
        setValue(next);
    }
}

function setTextList(event: Event): void {
    const values = (event.target as HTMLInputElement).value
        .split(',')
        .map((item) => item.trim())
        .filter(Boolean);

    if (values.length > 0) {
        setValue(values);
    }
}
</script>

<template>
    <div
        class="grid items-center gap-2 rounded-lg bg-surface p-2 sm:grid-cols-[minmax(0,1.6fr)_9rem_minmax(0,1fr)_auto]"
    >
        <select
            class="field-input"
            aria-label="Finding"
            :value="model.field"
            :disabled="disabled"
            @change="changeField"
        >
            <optgroup
                v-for="group in groups"
                :key="group.group"
                :label="group.group"
            >
                <option
                    v-for="item in group.fields"
                    :key="item.field"
                    :value="item.field"
                >
                    {{ item.label }}
                </option>
            </optgroup>
        </select>
        <select
            class="field-input"
            aria-label="Comparison"
            :value="model.operator"
            :disabled="disabled"
            @change="changeOperator"
        >
            <option
                v-for="operator in operators"
                :key="operator"
                :value="operator"
            >
                {{ OPERATOR_LABELS[operator] }}
            </option>
        </select>

        <span
            v-if="model.operator === 'known' || model.operator === 'missing'"
        />
        <div v-else-if="model.operator === 'between'" class="flex gap-2">
            <input
                v-for="position in [0, 1]"
                :key="position"
                type="number"
                step="any"
                class="field-input"
                :aria-label="position === 0 ? 'From' : 'To'"
                :value="list[position]"
                :disabled="disabled"
                @change="setNumber($event, position)"
            />
        </div>
        <input
            v-else-if="field?.type === 'number'"
            type="number"
            step="any"
            class="field-input"
            aria-label="Value"
            :value="model.value"
            :disabled="disabled"
            @change="setNumber($event)"
        />
        <div
            v-else-if="field?.type === 'choice' && model.operator === 'in'"
            class="flex flex-wrap gap-1.5"
        >
            <button
                v-for="option in field.options"
                :key="option"
                type="button"
                :disabled="disabled"
                :aria-pressed="list.includes(option)"
                :class="[
                    'rounded-full border px-2.5 py-1 text-xs capitalize',
                    list.includes(option)
                        ? 'border-brand-600 bg-brand-50 text-brand-800'
                        : 'border-line text-soft',
                ]"
                @click="toggleOption(option)"
            >
                {{ option }}
            </button>
        </div>
        <select
            v-else-if="field?.type === 'choice'"
            class="field-input"
            aria-label="Value"
            :value="model.value"
            :disabled="disabled"
            @change="setValue(($event.target as HTMLSelectElement).value)"
        >
            <option
                v-for="option in field.options"
                :key="option"
                :value="option"
            >
                {{ option }}
            </option>
        </select>
        <input
            v-else-if="model.operator === 'in'"
            class="field-input"
            aria-label="Values, separated by commas"
            :value="list.join(', ')"
            :disabled="disabled"
            @change="setTextList"
        />
        <input
            v-else
            class="field-input"
            aria-label="Value"
            maxlength="100"
            :value="model.value"
            :disabled="disabled"
            @change="setValue(($event.target as HTMLInputElement).value)"
        />

        <button
            v-if="!disabled"
            type="button"
            class="justify-self-end rounded-lg p-2 text-faint hover:bg-canvas hover:text-red-700"
            aria-label="Remove condition"
            @click="$emit('remove')"
        >
            <AppIcon name="x" class="size-4" />
        </button>
    </div>
</template>
