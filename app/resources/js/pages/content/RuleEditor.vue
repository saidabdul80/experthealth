<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import FormField from '@/components/base/FormField.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import ConditionGroupEditor from '@/components/content/ConditionGroupEditor.vue';
import ReviewPanel from '@/components/content/ReviewPanel.vue';
import RuleHistory from '@/components/content/RuleHistory.vue';
import RuleStatusActions from '@/components/content/RuleStatusActions.vue';
import RuleTester from '@/components/content/RuleTester.vue';
import { useApiForm } from '@/composables/useApiForm';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { useOptions } from '@/composables/useOptions';
import { api, ApiError } from '@/lib/api';
import type { ApiRoute, Wrapped } from '@/lib/api';
import { referenceData } from '@/routes/api';
import {
    destroy as destroyRule,
    fields as ruleFields,
    review,
    show as ruleApi,
    store as storeRule,
    update as updateRule,
} from '@/routes/api/admin/rules';
import { index as rulesIndex, show as ruleShow } from '@/routes/content/rules';
import type {
    ConditionGroup,
    ReferenceData,
    Rule,
    RuleField,
    Urgency,
} from '@/types';

const props = defineProps<{ ruleId: number | null }>();

const { canPermission } = useCurrentUser();
// Authoring follows the permission, so a custom role can write content too.
const canAuthor = canPermission('clinical_content.manage');
const fieldList = useResource<Wrapped<RuleField[]>>(() => ruleFields());
const reference = useResource<Wrapped<ReferenceData>>(() => referenceData());
const rule = ref<Rule | null>(null);
const loadError = ref<ApiError | null>(null);
const working = ref(false);

const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    rule_key: '',
    name: '',
    category: 'diagnostic' as Rule['category'],
    disease_id: null as number | null,
    conditions: { all: [] } as ConditionGroup,
    output: {
        summary: '',
        urgency: 'routine_review' as Urgency,
        suggested_investigations: [] as string[],
        considerations: [] as string[],
    },
    priority: 100,
    source_reference: '',
}));

const saved = ref('');
const dirty = computed(() => JSON.stringify(fields) !== saved.value);

function fill(value: Rule): void {
    rule.value = value;
    reset({
        rule_key: value.rule_key,
        name: value.name,
        category: value.category,
        disease_id: value.disease_id,
        conditions: value.conditions,
        output: {
            ...value.output,
            suggested_investigations: [
                ...value.output.suggested_investigations,
            ],
            considerations: [...value.output.considerations],
        },
        priority: value.priority,
        source_reference: value.source_reference ?? '',
    });
    saved.value = JSON.stringify(fields);
}

async function load(): Promise<void> {
    if (props.ruleId === null) {
        rule.value = null;
        reset();
        saved.value = JSON.stringify(fields);

        return;
    }

    if (import.meta.env.SSR) {
        return;
    }

    try {
        const result = await api<Wrapped<Rule>>(ruleApi(props.ruleId));
        loadError.value = null;
        fill(result.data);
    } catch (failure) {
        loadError.value = failure as ApiError;
    }
}

watch(() => props.ruleId, load, { immediate: true });

const readOnly = computed(
    () => !canAuthor.value || (rule.value !== null && !rule.value.editable),
);
const ready = computed(
    () =>
        fieldList.data.value !== null &&
        reference.data.value !== null &&
        (props.ruleId === null || rule.value !== null),
);
const failure = computed(
    () => loadError.value ?? fieldList.error.value ?? reference.error.value,
);

const considerations = computed({
    get: () => fields.output.considerations.join('\n'),
    set: (value: string) => {
        fields.output.considerations = value.split('\n');
    },
});

const categories = useOptions<Rule['category']>('rule_categories');
const urgencies = useOptions('urgencies');

async function save(): Promise<boolean> {
    const payload = {
        ...fields,
        disease_id: fields.category === 'safety' ? null : fields.disease_id,
        output: {
            ...fields.output,
            considerations: fields.output.considerations
                .map((line) => line.trim())
                .filter(Boolean),
        },
    };
    const result = await submit<Wrapped<Rule>>(
        rule.value ? updateRule(rule.value.id) : storeRule(),
        payload,
    );

    if (!result) {
        toast.error('Check the highlighted fields.');

        return false;
    }

    if (rule.value === null) {
        toast.success('Draft created.');
        router.visit(ruleShow.url(result.data.id));
    } else {
        fill(result.data);
        toast.success('Rule saved.');
    }

    return true;
}

async function act(route: ApiRoute, message: string): Promise<void> {
    working.value = true;

    try {
        const result = await api<Wrapped<Rule>>(route);
        toast.success(message);

        if (result.data.id === rule.value?.id) {
            fill(result.data);
        } else {
            router.visit(ruleShow.url(result.data.id));
        }
    } catch (error) {
        toast.error((error as ApiError).message);
    } finally {
        working.value = false;
    }
}

async function remove(): Promise<void> {
    if (!rule.value || !window.confirm('Delete this draft?')) {
        return;
    }

    try {
        await api(destroyRule(rule.value.id));
        toast.success('Draft deleted.');
        router.visit(rulesIndex.url());
    } catch (error) {
        toast.error((error as ApiError).message);
    }
}

function onReviewed(value: unknown): void {
    fill(value as Rule);
    toast.success('Review recorded.');
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            :title="rule?.name ?? 'New rule'"
            :subtitle="
                rule ? `${rule.rule_key} · version ${rule.version}` : undefined
            "
            :back="{ href: rulesIndex.url(), label: 'Rules' }"
        >
            <template v-if="rule">
                <span class="flex items-center">
                    <StatusBadge
                        :status="rule.status"
                        :label="rule.status_label"
                    />
                </span>
                <RuleStatusActions
                    v-if="canAuthor"
                    :rule="rule"
                    :dirty="dirty"
                    :working="working"
                    @act="act"
                />
            </template>
            <AppButton
                v-if="!readOnly && ready"
                :loading="processing"
                :disabled="rule !== null && !dirty"
                @click="save"
                >{{ rule ? 'Save changes' : 'Create draft' }}</AppButton
            >
        </PageHeader>

        <div v-if="failure && !ready" class="panel">
            <ErrorState :error="failure" @retry="load" />
        </div>
        <div v-else-if="!ready" class="panel"><SkeletonRows /></div>

        <div
            v-else
            class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]"
        >
            <fieldset
                class="flex min-w-0 flex-col gap-5"
                :disabled="readOnly || processing"
            >
                <section class="grid gap-5 panel p-5 sm:grid-cols-2">
                    <FormField
                        label="Name"
                        for="rule-name"
                        :error="errors.name"
                    >
                        <input
                            id="rule-name"
                            v-model="fields.name"
                            maxlength="255"
                            class="field-input"
                        />
                    </FormField>
                    <FormField
                        label="Key"
                        for="rule-key"
                        help="A permanent identifier shared by every version. Lowercase letters, numbers and underscores."
                        :error="errors.rule_key"
                    >
                        <input
                            id="rule-key"
                            v-model="fields.rule_key"
                            maxlength="64"
                            pattern="[a-z0-9_]+"
                            :disabled="rule !== null"
                            class="field-input"
                        />
                    </FormField>
                    <FormField
                        label="Type"
                        help="Safety rules raise an alert and can only raise urgency. Diagnostic rules suggest a condition to consider."
                        :error="errors.category"
                    >
                        <SegmentedControl
                            v-model="fields.category"
                            label="Type"
                            :options="categories"
                            :disabled="readOnly"
                        />
                    </FormField>
                    <FormField
                        v-if="fields.category === 'diagnostic'"
                        label="Condition"
                        for="rule-disease"
                        :error="errors.disease_id"
                    >
                        <select
                            id="rule-disease"
                            v-model="fields.disease_id"
                            class="field-input"
                        >
                            <option :value="null" disabled>Choose one</option>
                            <option
                                v-for="disease in reference.data.value?.data
                                    .diseases ?? []"
                                :key="disease.id"
                                :value="disease.id"
                            >
                                {{ disease.name }}
                            </option>
                        </select>
                    </FormField>
                </section>

                <section class="flex flex-col gap-3 panel p-5">
                    <h2 class="flex items-center gap-1.5 font-semibold">
                        Conditions
                        <HelpTip
                            label="Conditions"
                            text="Only findings from the catalogue can be compared. A finding that was not recorded counts as missing, so the rule becomes possible rather than matched."
                        />
                    </h2>
                    <ConditionGroupEditor
                        v-model="fields.conditions"
                        :fields="fieldList.data.value?.data ?? []"
                        :disabled="readOnly"
                    />
                    <p
                        v-if="errors.conditions"
                        class="text-[13px] text-red-700"
                        role="alert"
                    >
                        {{ errors.conditions }}
                    </p>
                </section>

                <section class="grid gap-5 panel p-5 sm:grid-cols-2">
                    <FormField
                        class="sm:col-span-2"
                        label="Message to staff"
                        for="rule-summary"
                        :error="errors['output.summary']"
                    >
                        <textarea
                            id="rule-summary"
                            v-model="fields.output.summary"
                            rows="2"
                            maxlength="500"
                            class="field-input"
                        />
                    </FormField>
                    <FormField
                        label="Urgency"
                        for="rule-urgency"
                        :error="errors['output.urgency']"
                    >
                        <select
                            id="rule-urgency"
                            v-model="fields.output.urgency"
                            class="field-input"
                        >
                            <option
                                v-for="option in urgencies"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </FormField>
                    <FormField
                        label="Priority"
                        for="rule-priority"
                        help="Lower numbers are listed first. Priority never hides another rule."
                        :error="errors.priority"
                    >
                        <input
                            id="rule-priority"
                            v-model.number="fields.priority"
                            type="number"
                            min="1"
                            max="1000"
                            class="field-input"
                        />
                    </FormField>
                    <FormField
                        class="sm:col-span-2"
                        label="Suggested investigations"
                        optional
                        :error="errors['output.suggested_investigations']"
                    >
                        <div class="flex flex-wrap gap-x-4 gap-y-2">
                            <label
                                v-for="item in reference.data.value?.data
                                    .investigations ?? []"
                                :key="item.code"
                                class="flex items-center gap-2 text-sm"
                            >
                                <input
                                    v-model="
                                        fields.output.suggested_investigations
                                    "
                                    type="checkbox"
                                    :value="item.code"
                                    class="size-4 accent-brand-600"
                                />
                                {{ item.name }}
                            </label>
                        </div>
                    </FormField>
                    <FormField
                        class="sm:col-span-2"
                        label="Considerations"
                        for="rule-considerations"
                        optional
                        help="One point per line, up to ten."
                        :error="errors['output.considerations']"
                    >
                        <textarea
                            id="rule-considerations"
                            v-model="considerations"
                            rows="4"
                            class="field-input"
                        />
                    </FormField>
                    <FormField
                        class="sm:col-span-2"
                        label="Source"
                        for="rule-source"
                        optional
                        help="The guideline and edition this rule is based on."
                        :error="errors.source_reference"
                    >
                        <input
                            id="rule-source"
                            v-model="fields.source_reference"
                            maxlength="500"
                            class="field-input"
                        />
                    </FormField>
                </section>
            </fieldset>

            <div class="flex flex-col gap-4">
                <ReviewPanel
                    v-if="rule?.can_review"
                    :route="review(rule.id)"
                    subject="rule"
                    @reviewed="onReviewed"
                />
                <RuleTester
                    :conditions="fields.conditions"
                    :fields="fieldList.data.value?.data ?? []"
                />
                <RuleHistory
                    v-if="rule"
                    :rule="rule"
                    :can-delete="canAuthor && rule.status === 'draft'"
                    @remove="remove"
                />
            </div>
        </div>
    </div>
</template>
