<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import EvidenceList from '@/components/clinical/EvidenceList.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import { api, ApiError } from '@/lib/api';
import type { Wrapped } from '@/lib/api';
import { usedFields } from '@/lib/rules';
import { test as testRule } from '@/routes/api/admin/rules';
import type { ConditionGroup, RuleField } from '@/types';

const props = defineProps<{
    conditions: ConditionGroup;
    fields: RuleField[];
}>();

type Result = {
    truth: 'true' | 'false' | 'unknown';
    supporting: string[];
    contradicting: string[];
    missing: string[];
};

const facts = reactive<Record<string, string | number | ''>>({});
const result = ref<Result | null>(null);
const problem = ref<string | null>(null);
const running = ref(false);

const inputs = computed(() =>
    usedFields(props.conditions)
        .map((name) => props.fields.find((field) => field.field === name))
        .filter((field): field is RuleField => field !== undefined),
);

watch([() => props.conditions, facts], () => {
    result.value = null;
    problem.value = null;
});

const labels = {
    true: { text: 'Matched', tone: 'brand' as const },
    unknown: { text: 'Possible: findings missing', tone: 'amber' as const },
    false: { text: 'Not matched', tone: 'neutral' as const },
};

async function run(): Promise<void> {
    running.value = true;
    problem.value = null;
    const known = Object.fromEntries(
        inputs.value
            .map((field) => [field.field, facts[field.field]] as const)
            .filter(([, value]) => value !== undefined && value !== ''),
    );

    try {
        const reply = await api<Wrapped<Result>>(testRule(), {
            conditions: props.conditions,
            facts: known,
        });
        result.value = reply.data;
    } catch (failure) {
        const error = failure as ApiError;
        problem.value = error.fields.conditions ?? error.message;
    } finally {
        running.value = false;
    }
}
</script>

<template>
    <PanelSection
        title="Test this rule"
        help="Runs the conditions on sample findings. Leave a finding blank to see how the rule treats missing information. Nothing is saved."
    >
        <form class="flex flex-col gap-3" @submit.prevent="run">
            <label
                v-for="field in inputs"
                :key="field.field"
                class="grid grid-cols-[minmax(0,1fr)_9.5rem] items-center gap-3 text-sm"
            >
                <span class="min-w-0">{{ field.label }}</span>
                <select
                    v-if="field.type === 'choice'"
                    v-model="facts[field.field]"
                    class="field-input"
                >
                    <option :value="undefined">Not recorded</option>
                    <option
                        v-for="option in field.options"
                        :key="option"
                        :value="option"
                    >
                        {{ option }}
                    </option>
                </select>
                <input
                    v-else-if="field.type === 'number'"
                    v-model.number="facts[field.field]"
                    type="number"
                    step="any"
                    class="field-input"
                />
                <input
                    v-else
                    v-model="facts[field.field]"
                    maxlength="100"
                    class="field-input"
                />
            </label>

            <div>
                <AppButton
                    type="submit"
                    variant="secondary"
                    size="sm"
                    :loading="running"
                    :disabled="inputs.length === 0"
                    >Run test</AppButton
                >
            </div>

            <p v-if="problem" class="text-[13px] text-red-700" role="alert">
                {{ problem }}
            </p>
            <div
                v-if="result"
                class="flex flex-col gap-3 rounded-xl bg-canvas p-3"
                role="status"
            >
                <div>
                    <AppBadge :tone="labels[result.truth].tone">{{
                        labels[result.truth].text
                    }}</AppBadge>
                </div>
                <EvidenceList
                    title="Supporting"
                    kind="for"
                    :items="result.supporting"
                />
                <EvidenceList
                    title="Contradicting"
                    kind="against"
                    :items="result.contradicting"
                />
                <EvidenceList
                    title="Missing"
                    kind="missing"
                    :items="result.missing"
                />
            </div>
        </form>
    </PanelSection>
</template>
