<script lang="ts">
export type CatalogueKind = 'diseases' | 'symptoms' | 'investigations';
</script>

<script setup lang="ts">
import { computed, ref } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import FormField from '@/components/base/FormField.vue';
import ListHeader from '@/components/base/ListHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import ToggleSwitch from '@/components/base/ToggleSwitch.vue';
import DiseaseSymptoms from '@/components/content/DiseaseSymptoms.vue';
import { useApiForm } from '@/composables/useApiForm';
import { useList } from '@/composables/useList';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import type { Wrapped } from '@/lib/api';
import { plural } from '@/lib/format';
import * as diseases from '@/routes/api/admin/diseases';
import * as investigations from '@/routes/api/admin/investigations';
import * as symptoms from '@/routes/api/admin/symptoms';
import { referenceData } from '@/routes/api';
import type { Disease, Investigation, ReferenceData } from '@/types';

type Entry = Disease & Partial<Investigation>;
type SymptomLink = { symptom_id: number; relationship: string };

const props = defineProps<{ kind: CatalogueKind }>();

const endpoints = { diseases, symptoms, investigations };
const singular = {
    diseases: 'disease',
    symptoms: 'symptom',
    investigations: 'investigation',
};

const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    Entry,
    { search: string }
>(endpoints[props.kind].index(), { search: '' });
const reference = useResource<Wrapped<ReferenceData>>(() => referenceData());

const open = ref(false);
const editing = ref<Entry | null>(null);
const { fields, errors, processing, reset, submit } = useApiForm(() => ({
    code: '',
    name: '',
    description: '' as string | null,
    default_unit: '' as string | null,
    default_reference_range: '' as string | null,
    active: true,
    symptoms: [] as SymptomLink[],
}));

const title = computed(
    () => `${editing.value ? 'Edit' : 'Add'} ${singular[props.kind]}`,
);

function edit(entry: Entry | null): void {
    editing.value = entry;
    reset(
        entry
            ? {
                  code: entry.code,
                  name: entry.name,
                  description: entry.description ?? '',
                  default_unit: entry.default_unit ?? '',
                  default_reference_range: entry.default_reference_range ?? '',
                  active: entry.active,
                  symptoms: (entry.symptoms ?? []).map((link) => ({
                      symptom_id: link.symptom_id,
                      relationship: link.relationship,
                  })),
              }
            : {},
    );
    open.value = true;
}

function suggestCode(): void {
    if (!editing.value && fields.code === '') {
        fields.code = fields.name
            .trim()
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '')
            .slice(0, 64);
    }
}

async function save(): Promise<void> {
    const details =
        props.kind === 'investigations'
            ? {
                  default_unit: fields.default_unit,
                  default_reference_range: fields.default_reference_range,
              }
            : {
                  description: fields.description,
                  ...(props.kind === 'diseases'
                      ? { symptoms: fields.symptoms }
                      : {}),
              };
    const routes = endpoints[props.kind];
    const saved = await submit(
        editing.value ? routes.update(editing.value.id) : routes.store(),
        {
            ...(editing.value ? {} : { code: fields.code }),
            name: fields.name,
            active: fields.active,
            ...details,
        },
    );

    if (saved) {
        open.value = false;
        void reload();
        toast.success('Catalogue updated.');
    }
}

function subtitle(entry: Entry): string {
    if (props.kind === 'diseases') {
        return `${plural(entry.symptoms?.length ?? 0, 'linked symptom')}, ${plural(entry.rules_count ?? 0, 'rule')}`;
    }

    return props.kind === 'investigations'
        ? [entry.default_unit, entry.default_reference_range]
              .filter(Boolean)
              .join(' · ')
        : (entry.description ?? '');
}

const columns = ['Name', 'Details', 'Code', '', ''];
const template =
    '@3xl:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)_13rem_5rem_4rem]';
</script>

<template>
    <section class="@container overflow-hidden panel">
        <div
            class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5"
        >
            <SearchInput
                v-model="filters.search"
                placeholder="Search name or code"
            />
            <AppButton size="sm" icon="plus" @click="edit(null)"
                >Add {{ singular[kind] }}</AppButton
            >
        </div>
        <ErrorState v-if="error && !loaded" :error="error" @retry="reload" />
        <SkeletonRows v-else-if="!loaded" :rows="8" />
        <EmptyState
            v-else-if="items.length === 0"
            icon="list"
            title="Nothing matches"
        />
        <template v-else>
            <ListHeader :columns="columns" :class="template" />
            <ul
                :class="[
                    'divide-y divide-line transition-opacity',
                    loading && 'opacity-60',
                ]"
            >
                <li
                    v-for="entry in items"
                    :key="entry.id"
                    :class="[
                        'flex flex-wrap items-center gap-x-5 gap-y-1 px-5 py-2.5 text-sm @3xl:grid',
                        template,
                    ]"
                >
                    <p class="min-w-0 basis-full text-[15px] font-medium">
                        {{ entry.name }}
                    </p>
                    <p class="min-w-0 truncate text-soft">
                        {{ subtitle(entry) }}
                    </p>
                    <span class="min-w-0 truncate mono-id text-faint">{{
                        entry.code
                    }}</span>
                    <span>
                        <AppBadge v-if="!entry.active">Inactive</AppBadge>
                    </span>
                    <div class="ml-auto flex">
                        <AppButton
                            variant="ghost"
                            size="sm"
                            @click="edit(entry)"
                            >Edit</AppButton
                        >
                    </div>
                </li>
            </ul>
        </template>
        <PaginationBar v-model="page" :meta="meta" />

        <AppModal
            :open="open"
            :title="title"
            :size="kind === 'diseases' ? 'md' : 'sm'"
            @close="open = false"
        >
            <form
                id="catalogue-form"
                class="flex flex-col gap-4"
                @submit.prevent="save"
            >
                <FormField label="Name" for="entry-name" :error="errors.name">
                    <input
                        id="entry-name"
                        v-model="fields.name"
                        v-focus
                        maxlength="255"
                        required
                        class="field-input"
                        @blur="suggestCode"
                    />
                </FormField>
                <FormField
                    v-if="!editing"
                    label="Code"
                    for="entry-code"
                    help="Lowercase letters, numbers and underscores. Rules refer to it, so it is permanent."
                    :error="errors.code"
                >
                    <input
                        id="entry-code"
                        v-model="fields.code"
                        maxlength="64"
                        pattern="[a-z0-9_]+"
                        required
                        class="field-input"
                    />
                </FormField>
                <div
                    v-if="kind === 'investigations'"
                    class="grid grid-cols-2 gap-4"
                >
                    <FormField
                        label="Usual unit"
                        for="entry-unit"
                        optional
                        :error="errors.default_unit"
                    >
                        <input
                            id="entry-unit"
                            v-model="fields.default_unit"
                            maxlength="32"
                            class="field-input"
                        />
                    </FormField>
                    <FormField
                        label="Reference range"
                        for="entry-range"
                        optional
                        :error="errors.default_reference_range"
                    >
                        <input
                            id="entry-range"
                            v-model="fields.default_reference_range"
                            maxlength="64"
                            class="field-input"
                        />
                    </FormField>
                </div>
                <FormField
                    v-else
                    label="Description"
                    for="entry-description"
                    optional
                    :error="errors.description"
                >
                    <textarea
                        id="entry-description"
                        v-model="fields.description"
                        rows="2"
                        maxlength="1000"
                        class="field-input"
                    />
                </FormField>
                <DiseaseSymptoms
                    v-if="kind === 'diseases'"
                    v-model="fields.symptoms"
                    :symptoms="reference.data.value?.data.symptoms ?? []"
                    :known="editing?.symptoms ?? []"
                    :error="errors.symptoms"
                />
                <ToggleSwitch v-model="fields.active" label="Active" />
            </form>
            <template #footer>
                <AppButton variant="secondary" @click="open = false"
                    >Cancel</AppButton
                >
                <AppButton
                    type="submit"
                    form="catalogue-form"
                    :loading="processing"
                    >Save</AppButton
                >
            </template>
        </AppModal>
    </section>
</template>
