<script setup lang="ts">
import { computed } from 'vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import ListHeader from '@/components/base/ListHeader.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useList } from '@/composables/useList';
import { capitalize, formatDateTime } from '@/lib/format';
import { auditLogs } from '@/routes/api/admin';
import type { AuditLog } from '@/types';

const assistant = useAssistant();

const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    AuditLog,
    { search: string; area: string; from: string; to: string }
>(auditLogs(), { search: '', area: '', from: '', to: '' });

const areas = computed(() => [
    { value: 'auth', label: 'Sign-in' },
    { value: 'patient', label: 'Patients' },
    { value: 'consultation', label: 'Consultations' },
    { value: 'clinical_diagnosis', label: 'Clinical decisions' },
    { value: 'ai_assessment', label: assistant.value.short_name },
    { value: 'rule', label: 'Rules' },
    { value: 'knowledge', label: 'Knowledge base' },
    { value: 'user', label: 'Users' },
    { value: 'facility', label: 'Facilities' },
    { value: 'portal', label: 'Patient portal' },
]);

function describe(action: string): string {
    const [area = '', event = ''] = action.split('.');

    const label =
        areas.value.find((item) => item.value === area)?.label ??
        capitalize(area);

    return `${label}: ${event.replaceAll('_', ' ')}`;
}

function details(log: AuditLog): string {
    return Object.entries(log.metadata ?? {})
        .filter(([, value]) => value !== null && value !== '')
        .map(
            ([key, value]) =>
                `${key.replaceAll('_', ' ')}: ${Array.isArray(value) ? value.join(', ') : String(value)}`,
        )
        .join(' · ');
}

const columns = ['When', 'Action', 'Details', 'By'];
const template = '@3xl:grid-cols-[8rem_minmax(0,1fr)_minmax(0,1.3fr)_11rem]';
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Audit log"
            help="Who did what and when. Entries hold identifiers and field names only, never clinical text."
        />

        <section class="@container overflow-hidden panel">
            <div
                class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3.5"
            >
                <SearchInput
                    v-model="filters.search"
                    placeholder="Search person or action"
                />
                <select
                    v-model="filters.area"
                    class="field-input w-auto"
                    aria-label="Area"
                >
                    <option value="">All areas</option>
                    <option
                        v-for="area in areas"
                        :key="area.value"
                        :value="area.value"
                    >
                        {{ area.label }}
                    </option>
                </select>
                <div class="flex items-center gap-2">
                    <input
                        v-model="filters.from"
                        type="date"
                        class="field-input w-auto"
                        aria-label="From date"
                        :max="filters.to || undefined"
                    />
                    <span class="text-sm text-faint">to</span>
                    <input
                        v-model="filters.to"
                        type="date"
                        class="field-input w-auto"
                        aria-label="To date"
                        :min="filters.from || undefined"
                    />
                </div>
            </div>
            <ErrorState
                v-if="error && !loaded"
                :error="error"
                @retry="reload"
            />
            <SkeletonRows v-else-if="!loaded" :rows="8" />
            <EmptyState
                v-else-if="items.length === 0"
                icon="shield"
                title="No entries match"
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
                        v-for="log in items"
                        :key="log.id"
                        :class="[
                            'grid items-baseline gap-x-5 gap-y-1 px-5 py-3 text-sm',
                            template,
                        ]"
                    >
                        <time
                            :datetime="log.created_at"
                            class="text-soft tabular-nums"
                            >{{ formatDateTime(log.created_at) }}</time
                        >
                        <span class="text-[15px] font-medium">{{
                            describe(log.action)
                        }}</span>
                        <span class="min-w-0 break-words text-soft">
                            <span v-if="log.resource_id" class="mono-id"
                                >#{{ log.resource_id }}</span
                            >
                            {{ details(log) }}
                        </span>
                        <span>
                            {{ log.actor ?? 'Unknown' }}
                            <span
                                v-if="log.actor_role"
                                class="block text-[13px] text-faint"
                                >{{ log.actor_role }}</span
                            >
                        </span>
                    </li>
                </ul>
            </template>
            <PaginationBar v-model="page" :meta="meta" />
        </section>
    </div>
</template>
