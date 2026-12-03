<script setup lang="ts">
import { ref } from 'vue';
import AppButton from '@/components/base/AppButton.vue';
import FormField from '@/components/base/FormField.vue';
import { useApiForm } from '@/composables/useApiForm';
import { toast } from '@/composables/useToast';
import type { Wrapped } from '@/lib/api';
import {
    store as storeDocument,
    update as updateDocument,
} from '@/routes/api/admin/knowledge-documents';
import type { KnowledgeDocument } from '@/types';

const props = defineProps<{ document?: KnowledgeDocument }>();
const emit = defineEmits<{
    saved: [document: KnowledgeDocument];
    cancel: [];
}>();

const { fields, errors, processing, submit } = useApiForm(() => ({
    title: props.document?.title ?? '',
    source_version: props.document?.source_version ?? '',
    source_url: props.document?.source_url ?? '',
    content: props.document?.content ?? '',
}));
const file = ref<File | null>(null);

function chooseFile(event: Event): void {
    file.value = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function payload(): unknown {
    if (!file.value) {
        return fields;
    }

    const body = new FormData();
    body.set('title', fields.title);
    body.set('source_version', fields.source_version);
    body.set('source_url', fields.source_url);
    body.set('file', file.value);

    return body;
}

async function save(): Promise<void> {
    const result = await submit<Wrapped<KnowledgeDocument>>(
        props.document ? updateDocument(props.document.id) : storeDocument(),
        payload(),
    );

    if (result) {
        toast.success(
            props.document ? 'Document saved.' : 'Draft document added.',
        );
        emit('saved', result.data);
    }
}
</script>

<template>
    <form class="flex flex-col gap-4" @submit.prevent="save">
        <FormField label="Title" for="document-title" :error="errors.title">
            <input
                id="document-title"
                v-model="fields.title"
                maxlength="255"
                required
                class="field-input"
            />
        </FormField>
        <div class="grid gap-4 sm:grid-cols-2">
            <FormField
                label="Version"
                for="document-version"
                optional
                help="For example the edition or year, so staff can tell which guideline was quoted."
                :error="errors.source_version"
            >
                <input
                    id="document-version"
                    v-model="fields.source_version"
                    maxlength="64"
                    class="field-input"
                />
            </FormField>
            <FormField
                label="Link to the original"
                for="document-url"
                optional
                :error="errors.source_url"
            >
                <input
                    id="document-url"
                    v-model="fields.source_url"
                    type="url"
                    maxlength="500"
                    class="field-input"
                />
            </FormField>
        </div>
        <FormField
            v-if="!document"
            label="File"
            for="document-file"
            optional
            :error="errors.file"
        >
            <input
                id="document-file"
                type="file"
                accept=".txt,.md,text/plain,text/markdown"
                class="text-sm file:mr-3 file:rounded-lg file:border file:border-line file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-medium"
                @change="chooseFile"
            />
        </FormField>
        <FormField
            v-if="!file"
            label="Text"
            for="document-content"
            help="Start each section with a heading line such as ## Danger signs. Sections are quoted separately."
            :error="errors.content"
        >
            <textarea
                id="document-content"
                v-model="fields.content"
                rows="12"
                maxlength="200000"
                required
                class="field-input font-mono text-[13px]"
            />
        </FormField>
        <div class="flex justify-end gap-2">
            <AppButton variant="secondary" @click="emit('cancel')"
                >Cancel</AppButton
            >
            <AppButton type="submit" :loading="processing">{{
                document ? 'Save document' : 'Add draft'
            }}</AppButton>
        </div>
    </form>
</template>
