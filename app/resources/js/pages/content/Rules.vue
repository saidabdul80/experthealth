<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import ListHeader from '@/components/base/ListHeader.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useList } from '@/composables/useList';
import { useOptions } from '@/composables/useOptions';
import { index as rulesApi } from '@/routes/api/admin/rules';
import { create as ruleCreate, show as ruleShow } from '@/routes/content/rules';
import type { Rule } from '@/types';

const assistant = useAssistant();

const { canPermission } = useCurrentUser();
// Authoring follows the permission, so a custom role can write content too.
const canAuthor = canPermission('clinical_content.manage');
const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    Rule,
    { search: string; status: string; category: string }
>(rulesApi(), { search: '', status: '', category: '' });

const statuses = useOptions('rule_statuses');
const categories = useOptions('rule_categories');

const columns = ['Rule', 'Condition', 'Type', 'Status', 'Version', ''];
const template =
    '@3xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_7rem_8rem_4rem_1rem]';
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Rules"
            :help="`Rules run before the ${assistant.short_name} is asked. A rule moves from draft to review, approval and activation. Demo rules were seeded for demonstration and have not been reviewed by a clinician.`"
        >
            <AppButton v-if="canAuthor" icon="plus" :href="ruleCreate.url()"
                >New rule</AppButton
            >
        </PageHeader>

        <section class="@container overflow-hidden panel">
            <div
                class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3.5"
            >
                <SearchInput
                    v-model="filters.search"
                    placeholder="Search rules"
                />
                <select
                    v-model="filters.status"
                    class="field-input w-auto"
                    aria-label="Status"
                >
                    <option value="">All statuses</option>
                    <option
                        v-for="status in statuses"
                        :key="status.value"
                        :value="status.value"
                    >
                        {{ status.label }}
                    </option>
                </select>
                <select
                    v-model="filters.category"
                    class="field-input w-auto"
                    aria-label="Type"
                >
                    <option value="">All types</option>
                    <option
                        v-for="option in categories"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <ErrorState
                v-if="error && !loaded"
                :error="error"
                @retry="reload"
            />
            <SkeletonRows v-else-if="!loaded" :rows="8" />
            <EmptyState
                v-else-if="items.length === 0"
                icon="branch"
                title="No rules match"
                text="Change the filters to see more."
            />
            <template v-else>
                <ListHeader :columns="columns" :class="template" />
                <ul
                    :class="[
                        'divide-y divide-line transition-opacity',
                        loading && 'opacity-60',
                    ]"
                >
                    <li v-for="rule in items" :key="rule.id">
                        <Link
                            :href="ruleShow.url(rule.id)"
                            :class="[
                                'group flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3 text-sm transition-colors hover:bg-canvas @3xl:grid',
                                template,
                            ]"
                        >
                            <p
                                class="min-w-0 basis-full truncate text-[15px] font-medium"
                            >
                                {{ rule.name }}
                            </p>
                            <p class="min-w-0 truncate text-soft">
                                {{ rule.disease ?? 'None' }}
                            </p>
                            <span>
                                <AppBadge
                                    :tone="
                                        rule.category === 'safety'
                                            ? 'red'
                                            : 'neutral'
                                    "
                                    >{{
                                        rule.category === 'safety'
                                            ? 'Safety'
                                            : 'Diagnostic'
                                    }}</AppBadge
                                >
                            </span>
                            <span>
                                <StatusBadge
                                    :status="rule.status"
                                    :label="rule.status_label"
                                />
                            </span>
                            <span
                                class="hidden text-soft tabular-nums @3xl:block"
                                >{{ rule.version }}</span
                            >
                            <AppIcon
                                name="chevron-right"
                                class="hidden size-4 text-faint transition-transform group-hover:translate-x-0.5 @3xl:block"
                            />
                        </Link>
                    </li>
                </ul>
            </template>
            <PaginationBar v-model="page" :meta="meta" />
        </section>
    </div>
</template>
