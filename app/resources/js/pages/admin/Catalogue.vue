<script setup lang="ts">
import { computed, ref } from 'vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import CatalogueTable from '@/components/content/CatalogueTable.vue';
import type { CatalogueKind } from '@/components/content/CatalogueTable.vue';

const kind = ref<CatalogueKind | null>('diseases');
const current = computed<CatalogueKind>(() => kind.value ?? 'diseases');

const options: { value: CatalogueKind; label: string }[] = [
    { value: 'diseases', label: 'Diseases' },
    { value: 'symptoms', label: 'Symptoms' },
    { value: 'investigations', label: 'Investigations' },
];
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Catalogue"
            help="Codes link findings to rules and cannot change once created. Deactivated entries disappear from new consultations and stay on old ones."
        >
            <SegmentedControl
                v-model="kind"
                label="Catalogue"
                :options="options"
            />
        </PageHeader>
        <CatalogueTable :key="current" :kind="current" />
    </div>
</template>
