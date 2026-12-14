<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import ErrorState from '@/components/base/ErrorState.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import SkeletonRows from '@/components/base/SkeletonRows.vue';
import StatusBadge from '@/components/base/StatusBadge.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import KnowledgeForm from '@/components/content/KnowledgeForm.vue';
import ReviewPanel from '@/components/content/ReviewPanel.vue';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { useResource } from '@/composables/useResource';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import type { ApiRoute, Wrapped } from '@/lib/api';
import { formatDateTime, plural, safeExternalUrl } from '@/lib/format';
import {
    archive,
    destroy as destroyDocument,
    publish,
    review,
    show as documentApi,
    submit as submitDocument,
} from '@/routes/api/admin/knowledge-documents';
import { index as knowledgeIndex } from '@/routes/content/knowledge';
import type { KnowledgeDocument } from '@/types';

const props = defineProps<{ documentId: number }>();

const { canPermission } = useCurrentUser();
// Authoring follows the permission, so a custom role can write content too.
const canAuthor = canPermission('clinical_content.manage');
const { data, error, reload } = useResource<Wrapped<KnowledgeDocument>>(() =>
    documentApi(props.documentId),
);
const document = computed(() => data.value?.data ?? null);
const editing = ref(false);
const working = ref(false);

function set(value: unknown): void {
    data.value = { data: value as KnowledgeDocument };
    editing.value = false;
}

async function act(route: ApiRoute, message: string): Promise<void> {
    working.value = true;

    try {
        const result = await api<Wrapped<KnowledgeDocument>>(route);
        set(result.data);
        toast.success(message);
    } catch (failure) {
        toast.error((failure as ApiError).message);
    } finally {
        working.value = false;
    }
}

async function remove(): Promise<void> {
    if (!window.confirm('Delete this draft?')) {
        return;
    }

    try {
        await api(destroyDocument(props.documentId));
        toast.success('Draft deleted.');
        router.visit(knowledgeIndex.url());
    } catch (failure) {
        toast.error((failure as ApiError).message);
    }
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            :title="document?.title ?? 'Document'"
            :subtitle="document?.source_version ?? undefined"
            :back="{ href: knowledgeIndex.url(), label: 'Knowledge base' }"
        >
            <template v-if="document">
                <span class="flex items-center">
                    <StatusBadge
                        :status="document.status"
                        :label="document.status_label"
                    />
                </span>
                <template v-if="canAuthor && !editing">
                    <template v-if="document.status === 'draft'">
                        <AppButton
                            variant="secondary"
                            icon="edit"
                            @click="editing = true"
                            >Edit</AppButton
                        >
                        <AppButton
                            :loading="working"
                            @click="
                                act(
                                    submitDocument(document.id),
                                    'Sent for review.',
                                )
                            "
                            >Send for review</AppButton
                        >
                    </template>
                    <AppButton
                        v-if="document.status === 'approved'"
                        :loading="working"
                        @click="
                            act(publish(document.id), 'Document published.')
                        "
                        >Publish</AppButton
                    >
                    <AppButton
                        v-if="document.status === 'published'"
                        variant="secondary"
                        :loading="working"
                        @click="act(archive(document.id), 'Document archived.')"
                        >Archive</AppButton
                    >
                </template>
            </template>
        </PageHeader>

        <div v-if="error && !document" class="panel">
            <ErrorState :error="error" @retry="reload" />
        </div>
        <div v-else-if="!document" class="panel"><SkeletonRows /></div>

        <div
            v-else
            class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]"
        >
            <section class="panel p-5">
                <KnowledgeForm
                    v-if="editing"
                    :document="document"
                    @saved="set"
                    @cancel="editing = false"
                />
                <p
                    v-else
                    class="text-sm leading-relaxed break-words whitespace-pre-line"
                >
                    {{ document.content }}
                </p>
            </section>

            <div class="flex flex-col gap-4">
                <ReviewPanel
                    v-if="document.can_review"
                    :route="review(document.id)"
                    subject="document"
                    @reviewed="
                        set($event);
                        toast.success('Review recorded.');
                    "
                />
                <PanelSection title="Details">
                    <dl class="flex flex-col gap-3 text-sm">
                        <div v-if="safeExternalUrl(document.source_url)">
                            <dt class="eyebrow">Original</dt>
                            <dd>
                                <a
                                    :href="safeExternalUrl(document.source_url)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="break-all text-brand-700 underline"
                                    >{{ document.source_url }}</a
                                >
                            </dd>
                        </div>
                        <div v-if="document.chunks_count">
                            <dt class="eyebrow">Searchable passages</dt>
                            <dd>
                                {{ plural(document.chunks_count, 'passage') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Author</dt>
                            <dd>
                                {{ document.created_by ?? 'Seeded demo data' }}
                            </dd>
                        </div>
                        <div v-if="document.reviewed_by">
                            <dt class="eyebrow">Last review</dt>
                            <dd>
                                {{ document.reviewed_by }},
                                {{ formatDateTime(document.reviewed_at) }}
                            </dd>
                        </div>
                        <div v-if="document.review_notes">
                            <dt class="eyebrow">Review notes</dt>
                            <dd class="whitespace-pre-line">
                                {{ document.review_notes }}
                            </dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Updated</dt>
                            <dd>{{ formatDateTime(document.updated_at) }}</dd>
                        </div>
                    </dl>
                    <AppButton
                        v-if="canAuthor && document.status === 'draft'"
                        class="mt-4"
                        variant="ghost"
                        size="sm"
                        icon="trash"
                        @click="remove"
                        >Delete draft</AppButton
                    >
                </PanelSection>
            </div>
        </div>
    </div>
</template>
