<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import AppModal from '@/components/base/AppModal.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import ListHeader from '@/components/base/ListHeader.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import PaginationBar from '@/components/base/PaginationBar.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import KnowledgeForm from '@/components/content/KnowledgeForm.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useList } from '@/composables/useList';
import { useOptions } from '@/composables/useOptions';
import { formatDate } from '@/lib/format';
import { index as documentsApi } from '@/routes/api/admin/knowledge-documents';
import { show as documentShow } from '@/routes/content/knowledge';
import type { KnowledgeDocument } from '@/types';

const assistant = useAssistant();

const { canPermission } = useCurrentUser();
// Authoring follows the permission, so a custom role can write content too.
const canAuthor = canPermission('clinical_content.manage');
const { filters, page, items, meta, loading, loaded, error, reload } = useList<
    KnowledgeDocument,
    { search: string; status: string }
>(documentsApi(), { search: '', status: '' });

const adding = ref(false);

const statuses = useOptions('knowledge_statuses');

const columns = ['Document', 'Version', 'Passages', 'Updated', 'Status', ''];
const template = '@3xl:grid-cols-[minmax(0,1fr)_7rem_5rem_7rem_7rem_1rem]';
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Knowledge base"
            :help="`Guidance the ${assistant.short_name} may quote. Only published documents are searched, and every citation is checked against them before it is shown.`"
        >
            <AppButton v-if="canAuthor" icon="plus" @click="adding = true"
                >Add document</AppButton
            >
        </PageHeader>

        <section class="@container overflow-hidden panel">
            <div
                class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3.5"
            >
                <SearchInput
                    v-model="filters.search"
                    placeholder="Search titles"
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
            </div>
            <ErrorState
                v-if="error && !loaded"
                :error="error"
                @retry="reload"
            />
            <SkeletonRows v-else-if="!loaded" />
            <EmptyState
                v-else-if="items.length === 0"
                icon="book"
                title="No documents match"
            />
            <template v-else>
                <ListHeader :columns="columns" :class="template" />
                <ul
                    :class="[
                        'divide-y divide-line transition-opacity',
                        loading && 'opacity-60',
                    ]"
                >
                    <li v-for="document in items" :key="document.id">
                        <Link
                            :href="documentShow.url(document.id)"
                            :class="[
                                'group flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3 text-sm transition-colors hover:bg-canvas @3xl:grid',
                                template,
                            ]"
                        >
                            <p
                                class="min-w-0 basis-full text-[15px] font-medium @3xl:truncate"
                            >
                                {{ document.title }}
                            </p>
                            <span class="truncate text-soft">{{
                                document.source_version ?? 'Not set'
                            }}</span>
                            <span
                                class="hidden text-soft tabular-nums @3xl:block"
                                >{{ document.chunks_count ?? 0 }}</span
                            >
                            <span class="text-soft">{{
                                formatDate(document.updated_at)
                            }}</span>
                            <span>
                                <StatusBadge
                                    :status="document.status"
                                    :label="document.status_label"
                                />
                            </span>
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

        <AppModal
            :open="adding"
            title="Add document"
            size="lg"
            help="Paste text or upload a .txt or .md file of up to 1 MB. Check that you may reuse the text. It starts as a draft."
            @close="adding = false"
        >
            <KnowledgeForm
                @cancel="adding = false"
                @saved="router.visit(documentShow.url($event.id))"
            />
        </AppModal>
    </div>
</template>
