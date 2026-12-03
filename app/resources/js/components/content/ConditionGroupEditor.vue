<script setup lang="ts">
import { computed } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import ConditionLeafEditor from '@/components/content/ConditionLeafEditor.vue';
import {
    groupChildren,
    groupMode,
    isGroup,
    leafFor,
    makeGroup,
    operatorsFor,
} from '@/lib/rules';
import type { ConditionGroup, ConditionNode, RuleField } from '@/types';

const props = withDefaults(
    defineProps<{ fields: RuleField[]; disabled: boolean; depth?: number }>(),
    { depth: 1 },
);
const model = defineModel<ConditionGroup>({ required: true });
defineEmits<{ remove: [] }>();

/** A group at depth four may hold conditions but no further groups. */
const MAX_GROUP_DEPTH = 4;

const mode = computed({
    get: () => groupMode(model.value),
    set: (value: 'all' | 'any' | null) => {
        model.value = makeGroup(value ?? 'all', children.value);
    },
});
const children = computed(() => groupChildren(model.value));

const modeOptions: { value: 'all' | 'any'; label: string }[] = [
    { value: 'all', label: 'All of' },
    { value: 'any', label: 'Any of' },
];

function setChildren(next: ConditionNode[]): void {
    model.value = makeGroup(mode.value ?? 'all', next);
}

function replace(index: number, node: ConditionNode): void {
    setChildren(
        children.value.map((child, position) =>
            position === index ? node : child,
        ),
    );
}

function remove(index: number): void {
    setChildren(children.value.filter((_, position) => position !== index));
}

function newLeaf(): ConditionNode | null {
    const first =
        props.fields.find((field) => field.group === 'Symptoms') ??
        props.fields[0];

    return first ? leafFor(first, operatorsFor(first)[0]!) : null;
}

function addLeaf(): void {
    const leaf = newLeaf();

    if (leaf) {
        setChildren([...children.value, leaf]);
    }
}

function addGroup(): void {
    const leaf = newLeaf();

    if (leaf) {
        setChildren([...children.value, { any: [leaf] }]);
    }
}
</script>

<template>
    <div
        :class="[
            'flex flex-col gap-2 rounded-xl border border-line p-3',
            depth % 2 === 1 ? 'bg-canvas' : 'bg-[#ecf1ef]',
        ]"
    >
        <div class="flex items-center justify-between gap-2">
            <SegmentedControl
                v-model="mode"
                size="sm"
                label="How conditions combine"
                :options="modeOptions"
                :disabled="disabled"
            />
            <button
                v-if="depth > 1 && !disabled"
                type="button"
                class="rounded-lg p-1.5 text-faint hover:text-red-700"
                aria-label="Remove group"
                @click="$emit('remove')"
            >
                <AppIcon name="x" class="size-4" />
            </button>
        </div>

        <template v-for="(child, index) in children" :key="index">
            <ConditionGroupEditor
                v-if="isGroup(child)"
                :model-value="child"
                :fields="fields"
                :disabled="disabled"
                :depth="depth + 1"
                @update:model-value="replace(index, $event)"
                @remove="remove(index)"
            />
            <ConditionLeafEditor
                v-else
                :model-value="child"
                :fields="fields"
                :disabled="disabled"
                @update:model-value="replace(index, $event)"
                @remove="remove(index)"
            />
        </template>

        <p v-if="children.length === 0" class="px-1 py-2 text-sm text-soft">
            Add at least one condition.
        </p>

        <div v-if="!disabled" class="flex flex-wrap gap-1">
            <AppButton variant="ghost" size="sm" icon="plus" @click="addLeaf"
                >Condition</AppButton
            >
            <AppButton
                v-if="depth < MAX_GROUP_DEPTH"
                variant="ghost"
                size="sm"
                icon="plus"
                @click="addGroup"
                >Group</AppButton
            >
        </div>
    </div>
</template>
